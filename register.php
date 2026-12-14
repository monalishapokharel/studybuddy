<?php

session_start();

include("connect.php");
require __DIR__ . '/mail-config.php';


/* ======================
   HELPER: send a flash message back to login.php
====================== */
function redirect_with_flash($type, $text, $form) {
    $_SESSION['flash'] = [
        'type' => $type,   // 'success' or 'error'
        'text' => $text,
        'form' => $form    // 'signup' or 'signin' — which panel to show
    ];
    header("Location: login.php");
    exit();
}


/* ======================
   CSRF CHECK (applies to both forms)
====================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
        redirect_with_flash('error', 'Your session expired. Please try again.', 'signin');
    }
}


/* ======================
   SIGNUP
====================== */
if (isset($_POST['signUp'])) {

    $first_name = trim($_POST['fName'] ?? '');
    $last_name  = trim($_POST['lName'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($first_name === '' || $last_name === '') {
        redirect_with_flash('error', 'First and last name are required.', 'signup');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirect_with_flash('error', 'Please enter a valid email address.', 'signup');
    }

    if (strlen($password) < 8) {
        redirect_with_flash('error', 'Password must be at least 8 characters.', 'signup');
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $check = $conn->prepare("SELECT email FROM users WHERE email=?");
    $check->bind_param("s", $email);
    $check->execute();
    $result = $check->get_result();
    $check->close();

    if ($result->num_rows > 0) {
        redirect_with_flash('error', 'An account with that email already exists.', 'signin');
    }

    $verificationToken  = bin2hex(random_bytes(32));
    $verificationExpiry = date('Y-m-d H:i:s', time() + (24 * 60 * 60)); // 24 hours

    $insert = $conn->prepare(
        "INSERT INTO users (first_name, last_name, email, password, is_verified, verification_token, verification_token_expiry)
         VALUES (?, ?, ?, ?, 0, ?, ?)"
    );
    $insert->bind_param("ssssss", $first_name, $last_name, $email, $hashedPassword, $verificationToken, $verificationExpiry);

    if ($insert->execute()) {
        $insert->close();

        $verifyLink = "https://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/verify_email.php?token=" . $verificationToken;

        $subject = "Verify your StudyBuddy email";
        $body = "
            <p>Hi " . htmlspecialchars($first_name) . ",</p>
            <p>Thanks for signing up for StudyBuddy! Please confirm your email address to activate your account:</p>
            <p><a href=\"$verifyLink\">$verifyLink</a></p>
            <p>This link expires in 24 hours.</p>
        ";
        $mailResult = send_mail($email, $first_name, $subject, $body);

        if ($mailResult !== true) {
            // TEMP DEBUG: shows the real SMTP error on screen so you can fix setup.
            // Remove this branch once email sending is confirmed working.
            redirect_with_flash('error', 'Account created, but the email failed to send: ' . $mailResult, 'signin');
        }

        redirect_with_flash('success', 'Account created! Check your email to verify your account before signing in.', 'signin');
    } else {
        $insert->close();
        redirect_with_flash('error', 'Registration failed. Please try again.', 'signup');
    }
}


/* ======================
   LOGIN
====================== */
if (isset($_POST['signIn'])) {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();

        if ($row['password'] && password_verify($password, $row['password'])) {

            if ((int) $row['is_verified'] !== 1) {
                redirect_with_flash(
                    'error',
                    'Please verify your email before signing in. Check your inbox, or resend the verification email below.',
                    'signin'
                );
            }

            // If "remember me" is checked, extend the session cookie to 30 days
            // before regenerating the session id.
            if ($remember) {
                $params = session_get_cookie_params();
                session_set_cookie_params(
                    time() + (30 * 24 * 60 * 60),
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
                session_regenerate_id(true);
            } else {
                session_regenerate_id(true);
            }

            $_SESSION = [];
            $_SESSION['email']   = $row['email'];
            $_SESSION['user_id'] = $row['user_id'];

            header("Location: dashboard.php");
            exit();

        } else {
            redirect_with_flash('error', 'Incorrect password. Please try again.', 'signin');
        }

    } else {
        redirect_with_flash('error', 'No account found with that email.', 'signin');
    }
}

?>