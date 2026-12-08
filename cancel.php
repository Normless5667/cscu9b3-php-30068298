<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_bookings.php');
    exit;
}

require_once __DIR__ . '/dbconnect.php';

$userId    = (int) $_SESSION['user_id'];
$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

if ($bookingId === false || $bookingId === null || $bookingId <= 0) {
    $_SESSION['flash_error'] = 'Invalid booking selected.';
    header('Location: my_bookings.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // Verify ownership and lock the booking row before deleting
    $selectStmt = $pdo->prepare(
        'SELECT event_id
         FROM bookings
         WHERE booking_id = ? AND user_id = ?
         FOR UPDATE'
    );
    $selectStmt->execute([$bookingId, $userId]);
    $booking = $selectStmt->fetch();

    if (!$booking) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'Booking not found or does not belong to your account.';
        header('Location: my_bookings.php');
        exit;
    }

    $deleteStmt = $pdo->prepare(
        'DELETE FROM bookings
         WHERE booking_id = ? AND user_id = ?'
    );
    $deleteStmt->execute([$bookingId, $userId]);

    if ($deleteStmt->rowCount() !== 1) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'Could not cancel the booking.';
        header('Location: my_bookings.php');
        exit;
    }

    // Restore one place safely within capacity bounds
    $updateStmt = $pdo->prepare(
        'UPDATE events
         SET remaining_places = remaining_places + 1
         WHERE event_id = ? AND remaining_places < capacity'
    );
    $updateStmt->execute([(int) $booking['event_id']]);

    if ($updateStmt->rowCount() !== 1) {
        $pdo->rollBack();
        $_SESSION['flash_error'] = 'Could not restore event capacity.';
        header('Location: my_bookings.php');
        exit;
    }

    $pdo->commit();
    $_SESSION['flash_success'] = 'Booking cancelled successfully.';
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_error'] = 'Cancellation failed due to a database error.';
}

header('Location: my_bookings.php');
exit;
