```php
<?php

session_start();
require 'connect.php';


// Get the invite code from the URL
$code = trim($_GET['code'] ?? '');


// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {

    // Save the invite code so it can be used after login
    $_SESSION['pending_invite_code'] = $code;

    // Send the user to the login page
    header("Location: login.php");
    exit;
}


$current_user_id = $_SESSION['user_id'];


// Check if an invite code was provided
if (!$code) {
    die("Invalid invite link.");
}


// Find the group using the invite code
$stmt = $conn->prepare(
    "SELECT group_id, group_name
     FROM groups
     WHERE invite_code = ?"
);

$stmt->bind_param("s", $code);
$stmt->execute();

$group = $stmt->get_result()->fetch_assoc();

$stmt->close();


// Stop if the invite code does not match any group
if (!$group) {
    die("This invite link is invalid or has expired. Ask the group admin for a new one.");
}


$group_id = $group['group_id'];


// Check if the user is already a member of this group
$stmt = $conn->prepare(
    "SELECT 1
     FROM group_members
     WHERE group_id = ? AND user_id = ?"
);

$stmt->bind_param("ii", $group_id, $current_user_id);
$stmt->execute();

$already = $stmt->get_result()->fetch_assoc();

$stmt->close();


// Add the user to the group if they are not already a member
if (!$already) {

    $stmt = $conn->prepare(
        "INSERT INTO group_members
         (group_id, user_id, role, joined_at)
         VALUES (?, ?, 'member', NOW())"
    );

    $stmt->bind_param("ii", $group_id, $current_user_id);

    $stmt->execute();

    $stmt->close();
}


// Remove the saved invite code after it has been used
unset($_SESSION['pending_invite_code']);


// Send the user directly to the group chat
header("Location: group_chat.php?group_id=" . $group_id);
exit;
