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

// Requirement: List available events and remaining places; exclude events with 0 places.
$stmt = $pdo->prepare(
    'SELECT e.event_id,
            e.title,
            c.category_name,
            e.event_date,
            e.location,
            e.capacity,
            e.remaining_places,
            b.booking_id AS user_booking_id
     FROM events e
     INNER JOIN categories c ON e.category_id = c.category_id
     LEFT JOIN bookings b ON e.event_id = b.event_id AND b.user_id = ?
     WHERE e.remaining_places > 0
     ORDER BY e.event_date ASC, e.event_id ASC'
);
$stmt->execute([$userId]);
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Available Events - Campus Event Booking</title>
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

    <h2>Available Events</h2>

    <?php if ($flashSuccess !== ''): ?>
        <p><strong>Success:</strong> <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if ($flashError !== ''): ?>
        <p><strong>Error:</strong> <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <?php if (count($events) === 0): ?>
        <p>There are currently no events with available places.</p>
    <?php else: ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>Event Title</th>
                    <th>Category</th>
                    <th>Date &amp; Time</th>
                    <th>Location</th>
                    <th>Remaining Places</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($events as $event): ?>
                    <tr>
                        <td><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($event['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int) $event['remaining_places'] ?> / <?= (int) $event['capacity'] ?></td>
                        <td>
                            <?php if ($event['user_booking_id'] !== null): ?>
                                Already booked
                            <?php else: ?>
                                <form method="post" action="book.php">
                                    <input type="hidden" name="event_id" value="<?= (int) $event['event_id'] ?>">
                                    <button type="submit">Book</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
