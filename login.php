<?php
require_once __DIR__ . '/includes/auth.php';
start_app_session();

if (!empty($_SESSION['admin_authenticated'])) {
    header('Location: dashboard.php');
    exit;
}

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $expectedCsrf = (string) ($_SESSION['login_csrf'] ?? '');
    // PROGRAMMER INPUT: Replace this demonstration password with a password hash when secure credentials are configured.
    $demoPassword = 'agmrcet';

    if ($expectedCsrf === '' || !hash_equals($expectedCsrf, $csrf)) {
        $errorMessage = 'Please refresh the page and try again.';
    } elseif (hash_equals($demoPassword, $password)) {
        session_regenerate_id(true);
        $_SESSION['admin_authenticated'] = true;
        unset($_SESSION['login_csrf']);
        header('Location: dashboard.php');
        exit;
    } else {
        $errorMessage = 'Incorrect Password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <main class="login-card">
        <div class="login-brand">AGMR CET</div>
        <h1>Admin Login</h1>
        <p>Automated Timetable Generation System</p>
        <form method="post" action="login.php">
            <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <p class="login-error" role="alert"><?php echo htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8'); ?></p>
            <button class="login-button" type="submit">Login</button>
        </form>
        <a class="back-link" href="index.php">Back to Home</a>
    </main>
</body>
</html>
