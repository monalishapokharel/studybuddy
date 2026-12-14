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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend'])) {

    $submittedToken = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Your session expired. Please try again.'];
        header("Location: resend_verification.php");
        exit();
    }

    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash'] = ['type' => 'error', 'text' => 'Please enter a valid email address.'];
        header("Location: resend_verification.php");
        exit();
    }

    $stmt = $conn->prepare("SELECT user_id, first_name, is_verified FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    // Same generic message whether or not the account exists / is already verified,
    // so this can't be used to probe registered emails.
    if ($user && (int) $user['is_verified'] !== 1) {
        $verificationToken  = bin2hex(random_bytes(32));
        $verificationExpiry = date('Y-m-d H:i:s', time() + (24 * 60 * 60));

        $update = $conn->prepare(
            "UPDATE users SET verification_token = ?, verification_token_expiry = ? WHERE user_id = ?"
        );
        $update->bind_param("ssi", $verificationToken, $verificationExpiry, $user['user_id']);
        $update->execute();
        $update->close();

        $verifyLink = "https://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/verify_email.php?token=" . $verificationToken;

        $subject = "Verify your StudyBuddy email";
        $body = "
            <p>Hi " . htmlspecialchars($user['first_name']) . ",</p>
            <p>Here's your new verification link for StudyBuddy:</p>
            <p><a href=\"$verifyLink\">$verifyLink</a></p>
            <p>This link expires in 24 hours.</p>
        ";
        send_mail($email, $user['first_name'], $subject, $body);
    }

    $_SESSION['flash'] = [
        'type' => 'success',
        'text' => 'If that email needs verifying, a new link has been sent.'
    ];
    header("Location: resend_verification.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Resend Verification - StudyBuddy</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=3">
    <link rel="stylesheet" href="theme.css?v=2">
    <link rel="stylesheet" href="mobile.css?v=9">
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

    <h1 class="form-title">Resend verification email</h1>
    <p class="form-subtitle">Enter your email and we'll send a new verification link</p>

    <form method="POST" action="resend_verification.php">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

        <div class="input-group">
            <svg class="sb-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/></svg>
            <input type="email" name="email" id="email" placeholder=" " required>
            <label for="email">Email</label>
        </div>

        <input type="submit" class="btn" value="Resend Link" name="resend">
    </form>

    <div class="links">
        <p>Already verified?</p>
        <a href="login.php" class="back-to-login">Sign In</a>
    </div>
</div>

</body>
</html>