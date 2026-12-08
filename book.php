<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: events.php');
    exit;
}

require_once __DIR__ . '/dbconnect.php';

$userId  = (int) $_SESSION['user_id'];
$eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);

if ($eventId === false || $eventId === null || $eventId <= 0) {
    $_SESSION['flash_error'] = 'Invalid event selected.';
    header('Location: events.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // Atomic conditional update locks the event row and prevents overselling
    $updateEvent = $pdo->prepare(
        'UPDATE events
         SET remaining_places = remaining_places - 1
         WHERE event_id = ? AND remaining_places > 0'
    );
    $updateEvent->execute([$eventId]);

    if ($updateEvent->rowCount() !== 1) {
        $pdo->rollBack();
        $existsStmt = $pdo->prepare('SELECT event_id FROM events WHERE event_id = ?');
        $existsStmt->execute([$eventId]);
        if ($existsStmt->fetch()) {
            $_SESSION['flash_error'] = 'Sorry, this event is already full.';
        } else {
            $_SESSION['flash_error'] = 'The selected event does not exist.';
        }
        header('Location: events.php');
        exit;
    }

    // Uniqueness of (user_id, event_id) is enforced atomically by uq_bookings_user_event;
    // a duplicate throws SQLSTATE 23000 and rolls back the remaining_places decrement above.
    $insertBooking = $pdo->prepare(
        'INSERT INTO bookings (user_id, event_id) VALUES (?, ?)'
    );
    $insertBooking->execute([$userId, $eventId]);

    $pdo->commit();
    $_SESSION['flash_success'] = 'Event booked successfully.';
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e->getCode() === '23000') {
        $_SESSION['flash_error'] = 'You have already booked this event.';
    } else {
        $_SESSION['flash_error'] = 'Booking failed due to a database error.';
    }
}

header('Location: events.php');
exit;
