<?php

// Buffer everything so no stray warnings/notices can corrupt the JSON output.
ob_start();

session_start();
header('Content-Type: application/json');

require 'connect.php';

// Helper to always send back clean, valid JSON — discarding any stray output first.
function send_json($data, int $statusCode = 200) {
    ob_end_clean(); // discard any warnings/notices printed so far
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

// Not logged in.
if (!isset($_SESSION['user_id'])) {
    send_json([]);
}

$group_id = intval($_GET['group_id'] ?? 0);
$current_user_id = $_SESSION['user_id'];

if ($group_id <= 0) {
    send_json(['error' => 'Invalid group_id'], 400);
}

if (!$conn) {
    send_json(['error' => 'Database connection failed'], 500);
}

// Confirm membership.
$stmt = $conn->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
if (!$stmt) {
    send_json(['error' => 'Query prepare failed: ' . $conn->error], 500);
}
$stmt->bind_param("ii", $group_id, $current_user_id);
$stmt->execute();
$member = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$member) {
    send_json([]); // not a member — return nothing, no error leak
}

// Get file-link messages for this group.
$stmt = $conn->prepare("
    SELECT m.message, m.sent_at, u.first_name, u.last_name
    FROM messages m
    JOIN users u ON m.user_id = u.user_id
    WHERE m.group_id = ? AND m.message LIKE '%<a href=%'
    ORDER BY m.sent_at DESC
");
if (!$stmt) {
    send_json(['error' => 'Query prepare failed: ' . $conn->error], 500);
}
$stmt->bind_param("i", $group_id);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$files = [];

foreach ($rows as $row) {
    // Only links that point into our uploads folder count as files.
    // This stops a typed message like <a href='javascript:...'> showing up here.
    if (preg_match(
        "/^<a href='(uploads\/[A-Za-z0-9_.-]+)' target='_blank'>(.*?)<\/a>$/u",
        $row['message'],
        $matches
    )) {
        $files[] = [
            'url'      => $matches[1],
            'filename' => trim(preg_replace('/^📎\s*/u', '', html_entity_decode(strip_tags($matches[2]), ENT_QUOTES, 'UTF-8'))),
            'sender'   => trim($row['first_name'] . ' ' . $row['last_name']),
            'sent_at'  => $row['sent_at'],
        ];
    }
}

send_json($files);