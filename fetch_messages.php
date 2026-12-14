
<?php

// Start the session so we can identify the logged-in user.
session_start();

// Connect PHP to the database.
require 'connect.php';


// Check if the user is logged in.
if (!isset($_SESSION['user_id'])) {

    // Send an unauthorized response if the user is not logged in.
    http_response_code(401);

    // Stop the script.
    exit;
}


// Get the group ID from the URL.
// intval() makes sure the value is treated as an integer.
$group_id = intval($_GET['group_id'] ?? 0);

// Only members of the group may read its messages.
$check = $conn->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
$check->bind_param("ii", $group_id, $_SESSION['user_id']);
$check->execute();
if (!$check->get_result()->fetch_row()) {
    http_response_code(403);
    header('Content-Type: application/json');
    echo json_encode([]);
    exit;
}


// Get all messages from the selected group.
$stmt = $conn->prepare("
    SELECT u.user_id, u.first_name, u.last_name, u.avatar, m.message, m.sent_at
    FROM messages m
    JOIN users u ON m.user_id = u.user_id
    WHERE m.group_id = ?
    ORDER BY m.sent_at ASC
");


// Put the group ID into the SQL query.
$stmt->bind_param("i", $group_id);


// Run the query.
$stmt->execute();


// Get the results from the database.
$result = $stmt->get_result();


// Create an empty array to store the messages.
$messages = [];


// Go through each message returned by the database.
while ($row = $result->fetch_assoc()) {

    // Use the user's uploaded avatar.
    // If there is no avatar, use the default image.
    $row['avatar'] = !empty($row['avatar'])
        ? $row['avatar']
        : 'uploads/default.png';


    // Add the message information to the messages array.
    $messages[] = $row;
}


// Tell the browser that the response is JSON data.
header('Content-Type: application/json');


// Convert the PHP array into JSON and send it to the frontend.
echo json_encode($messages);

?>

