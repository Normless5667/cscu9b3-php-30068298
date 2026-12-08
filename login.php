<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: events.php');
    exit;
}

require_once __DIR__ . '/dbconnect.php';

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT user_id, username, password_hash, full_name
             FROM users
             WHERE username = ?
             LIMIT 1'
        );
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            // Regenerate session ID on login to prevent session fixation
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int) $user['user_id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];

            header('Location: events.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Campus Event Booking</title>
</head>
<body>
    <h1>Campus Event Booking System</h1>
    <h2>User Login</h2>

    <?php if (isset($_GET['logged_out'])): ?>
        <p><strong>You have been logged out.</strong></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p><strong>Error:</strong> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
        <p>
            <label for="username">Username:</label><br>
            <input type="text" id="username" name="username"
                   value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" required>
        </p>
        <p>
            <label for="password">Password:</label><br>
            <input type="password" id="password" name="password" required>
        </p>
        <p>
            <button type="submit">Log In</button>
        </p>
    </form>
</body>
</html>
