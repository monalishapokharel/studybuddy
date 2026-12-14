<?php

session_start();

include 'connect.php';
require 'google-config.php';

// Show a clear message instead of a blank page when sign-in fails
function signin_failed(string $why): void {
    http_response_code(400);
    echo '<!doctype html><meta charset="utf-8"><title>Sign-in failed - StudyBuddy</title>'
       . '<div style="font-family:sans-serif;max-width:560px;margin:80px auto;padding:0 20px">'
       . '<h2>Google sign-in didn\'t work</h2><p>' . htmlspecialchars($why) . '</p>'
       . '<p><a href="login.php">Try again</a></p></div>';
    exit;
}

if (empty($_GET['code'])) {
    signin_failed('No sign-in code came back from Google. Please start again from the sign-in page.');
}

try {
    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
} catch (Throwable $e) {
    error_log('Google token request failed: ' . $e->getMessage());
    signin_failed('The server could not reach Google (' . get_class($e) . ': ' . $e->getMessage() . ').');
}
if (!empty($token['error'])) {
    signin_failed('Google refused the sign-in: ' . $token['error']
        . (isset($token['error_description']) ? ' - ' . $token['error_description'] : '')
        . '. If this says invalid_client, the Client secret in config.php is wrong.');
}
$client->setAccessToken($token);
$google = new Google_Service_Oauth2($client);
try {
    $user = $google->userinfo->get();
} catch (Throwable $e) {
    signin_failed('Could not read your Google profile (' . $e->getMessage() . ').');
}

$email = $user['email'];
$first_name = $user['given_name'];
$last_name = $user['family_name'] ?? "";
$google_avatar = $user['picture'];

/* Check whether user already exists */
$stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$existing = $result->fetch_assoc();
$stmt->close();

if ($existing === null) {

    // New user - use Google's picture as their starting avatar
    $insert = $conn->prepare(
        "INSERT INTO users (first_name, last_name, email, avatar) VALUES (?, ?, ?, ?)"
    );
    $insert->bind_param("ssss", $first_name, $last_name, $email, $google_avatar);
    $insert->execute();
    $insert->close();

} elseif (empty($existing['avatar'])) {

    // Existing user with no avatar set yet - use Google's picture
    $update = $conn->prepare("UPDATE users SET avatar=? WHERE email=?");
    $update->bind_param("ss", $google_avatar, $email);
    $update->execute();
    $update->close();

}
// else: user already has a custom avatar (e.g. uploaded via profile.php) - leave it alone

/* Get user again */
$stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

/* Reset session */
session_unset();
session_regenerate_id(true);

/* Store fresh user data */
$_SESSION['user_id'] = $row['user_id'];
$_SESSION['email'] = $row['email'];

header("Location: dashboard.php");
exit();

?>