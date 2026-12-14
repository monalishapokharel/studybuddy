<?php
session_start();
include("connect.php");

$token = $_GET['token'] ?? '';
$status = 'invalid'; // invalid | expired | success

if ($token !== '') {
    $stmt = $conn->prepare(
        "SELECT user_id, first_name, verification_token_expiry, is_verified FROM users WHERE verification_token = ?"
    );
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user) {
        if ((int) $user['is_verified'] === 1) {
            $status = 'already';
        } elseif (strtotime($user['verification_token_expiry']) > time()) {
            $update = $conn->prepare(
                "UPDATE users SET is_verified = 1, verification_token = NULL, verification_token_expiry = NULL WHERE user_id = ?"
            );
            $update->bind_param("i", $user['user_id']);
            $update->execute();
            $update->close();
            $status = 'success';
        } else {
            $status = 'expired';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify Email - StudyBuddy</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=3">
    <link rel="stylesheet" href="mobile.css?v=1">
</head>
<body>

<div class="auth-logo">STUDYBUDDY</div>

<div class="container">
    <div class="form-card-accent"></div>

    <?php if ($status === 'success'): ?>
        <div class="verify-icon verify-success"><i class="fas fa-check"></i></div>
        <h1 class="form-title">Email verified!</h1>
        <p class="form-subtitle">Hi <?= htmlspecialchars($user['first_name']) ?>, your account is now active.</p>
        <div class="links" style="margin-top: 1.4rem;">
            <a href="login.php" class="btn" style="display:block; text-align:center; text-decoration:none;">Sign In</a>
        </div>

    <?php elseif ($status === 'already'): ?>
        <div class="verify-icon verify-success"><i class="fas fa-check"></i></div>
        <h1 class="form-title">Already verified</h1>
        <p class="form-subtitle">This account has already been verified.</p>
        <div class="links" style="margin-top: 1.4rem;">
            <a href="login.php" class="btn" style="display:block; text-align:center; text-decoration:none;">Sign In</a>
        </div>

    <?php elseif ($status === 'expired'): ?>
        <div class="verify-icon verify-error"><i class="fas fa-clock"></i></div>
        <h1 class="form-title">Link expired</h1>
        <p class="form-subtitle">This verification link has expired.</p>
        <div class="links" style="margin-top: 1.4rem;">
            <a href="resend_verification.php" class="back-to-login">Resend verification email</a>
        </div>

    <?php else: ?>
        <div class="verify-icon verify-error"><i class="fas fa-xmark"></i></div>
        <h1 class="form-title">Invalid link</h1>
        <p class="form-subtitle">This verification link is invalid.</p>
        <div class="links" style="margin-top: 1.4rem;">
            <a href="resend_verification.php" class="back-to-login">Resend verification email</a>
        </div>
    <?php endif; ?>

</div>

</body>
</html>