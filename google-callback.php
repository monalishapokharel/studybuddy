<?php

session_start();

include 'connect.php';
require 'google-config.php';

$token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
$client->setAccessToken($token);

$google = new Google_Service_Oauth2($client);
$user = $google->userinfo->get();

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