
<?php

// Start the session so we can identify the logged-in user.
session_start();


// Check if the user is logged in.
if (!isset($_SESSION['user_id'])) {

    // Return an error if the user is not logged in.
    http_response_code(403);

    echo "Not logged in";
    exit();
}


// Get the logged-in user's ID.
$user_id = $_SESSION['user_id'];


// Connect to the database.
$con = new mysqli("127.0.0.1:3306", "root", "", "login");


// Check if the database connection failed.
if ($con->connect_error) {
    die("DB Connection failed: " . $con->connect_error);
}


// Get the group ID from the request.
$group_id = intval($_POST['group_id'] ?? 0);


// Get the message and remove extra spaces.
$message = trim($_POST['message'] ?? '');


// Only members of the group may post in it.
$check = $con->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
$check->bind_param("ii", $group_id, $user_id);
$check->execute();
if (!$check->get_result()->fetch_row()) {
    http_response_code(403);
    exit("You are not a member of this group.");
}

// Typed messages may not pretend to be file links (only upload_file.php makes those).
if (preg_match('/^\s*<a\s+href=/i', $message) || mb_strlen($message) > 2000) {
    http_response_code(400);
    exit("Invalid message.");
}

// Make sure both group ID and message are valid.
if ($group_id && $message !== '') {

    // Insert the new message into the messages table.
    $stmt = $con->prepare(
        "INSERT INTO messages (group_id, user_id, message)
         VALUES (?, ?, ?)"
    );


    // Send the group ID, user ID and message to the query.
    $stmt->bind_param("iis", $group_id, $user_id, $message);


    // Execute the insert query.
    $stmt->execute();


    // Tell the frontend that the message was saved.
    echo "Message sent";

} else {

    // Show this if the input is missing or invalid.
    echo "Invalid input";
}

?>

