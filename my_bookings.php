<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/dbconnect.php';

$userId   = (int) $_SESSION['user_id'];
$fullName = $_SESSION['full_name'] ?? $_SESSION['username'];

$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError   = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$stmt = $pdo->prepare(
    'SELECT b.booking_id,
            b.booked_at,
            e.event_id,
            e.title,
            c.category_name,
            e.event_date,
            e.location
     FROM bookings b
     INNER JOIN events e ON b.event_id = e.event_id
     INNER JOIN categories c ON e.category_id = c.category_id
     WHERE b.user_id = ?
     ORDER BY e.event_date ASC, b.booking_id ASC'
);
$stmt->execute([$userId]);
$bookings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Bookings - Campus Event Booking</title>
</head>
<body>
    <h1>Campus Event Booking System</h1>
    <p>
        Logged in as <strong><?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?></strong>
        | <a href="events.php">Available Events</a>
        | <a href="my_bookings.php">My Bookings</a>
        | <a href="logout.php">Logout</a>
    </p>
    <hr>

    <h2>My Bookings</h2>

    <?php if ($flashSuccess !== ''): ?>
        <p><strong>Success:</strong> <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($flashError !== ''): ?>
        <p><strong>Error:</strong> <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if (count($bookings) === 0): ?>
        <p>You have not booked any events yet. <a href="events.php">Browse available events</a>.</p>
    <?php else: ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Event Title</th>
                    <th>Category</th>
                    <th>Date &amp; Time</th>
                    <th>Location</th>
                    <th>Booked At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td><?= htmlspecialchars($booking['title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($booking['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($booking['event_date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($booking['location'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($booking['booked_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="post" action="cancel.php">
                                <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                                <button type="submit">Cancel Booking</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
