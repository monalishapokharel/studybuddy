<?php
session_start();
include("connect.php");
require __DIR__ . '/mail-config.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reset'])) {

    $submittedToken = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Your session expired. Please try again.'];
        header("Location: forgot_password.php");
        exit();
    }

    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Please enter a valid email address.'];
        header("Location: forgot_password.php");
        exit();
    }

    $stmt = $conn->prepare("SELECT user_id, first_name, email FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    // Always show the same success message, whether or not the email exists.
    // This avoids revealing which emails are registered.
    if ($user) {
        $token   = bin2hex(random_bytes(32));
        $expiry  = date('Y-m-d H:i:s', time() + 3600); // 1 hour from now

        $update = $conn->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE user_id = ?");
        $update->bind_param("ssi", $token, $expiry, $user['user_id']);
        $update->execute();
        $update->close();

        $resetLink = "https://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset_password.php?token=" . $token;

        $subject = "Reset your StudyBuddy password";
        $body = "
            <p>Hi " . htmlspecialchars($user['first_name']) . ",</p>
            <p>We received a request to reset your StudyBuddy password. Click the link below to choose a new one:</p>
            <p><a href=\"$resetLink\">$resetLink</a></p>
            <p>This link expires in 1 hour. If you didn't request this, you can safely ignore this email.</p>
        ";

        send_mail($user['email'], $user['first_name'], $subject, $body);
    }

    $_SESSION['flash'] = [
        'type' => 'success',
        'text' => 'If that email exists in our system, a reset link has been sent.'
    ];
    header("Location: forgot_password.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - StudyBuddy</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=3">
    <link rel="stylesheet" href="theme.css?v=1">
    <link rel="stylesheet" href="mobile.css?v=5">
</head>
<body>

<div class="auth-logo">STUDYBUDDY</div>

<?php if ($flash): ?>
    <div class="flash-message flash-<?= htmlspecialchars($flash['type']) ?>">
        <?= htmlspecialchars($flash['text']) ?>
    </div>
<?php endif; ?>

<div class="container">
    <div class="form-card-accent"></div>

    <h1 class="form-title">Reset your password</h1>
    <p class="form-subtitle">Enter your email and we'll send you a reset link</p>

    <form method="POST" action="forgot_password.php">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

        <div class="input-group">
            <svg class="sb-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/></svg>
            <input type="email" name="email" id="email" placeholder=" " required>
            <label for="email">Email</label>
        </div>

        <input type="submit" class="btn" value="Send Reset Link" name="send_reset">
    </form>

    <div class="links">
        <p>Remembered your password?</p>
        <a href="login.php" class="back-to-login">Sign In</a>
    </div>
</div>

</body>
</html>