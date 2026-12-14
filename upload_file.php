<?php
// Saves a file shared in a group chat, after checking who is uploading and what the file is.
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit("Unauthorized");
}

require 'connect.php';

$user_id  = (int) $_SESSION['user_id'];
$group_id = intval($_POST['group_id'] ?? 0);

// Only members of the group may upload to it
$stmt = $conn->prepare("SELECT 1 FROM group_members WHERE group_id = ? AND user_id = ?");
$stmt->bind_param("ii", $group_id, $user_id);
$stmt->execute();
if (!$stmt->get_result()->fetch_row()) {
    http_response_code(403);
    exit("You are not a member of this group.");
}
$stmt->close();

$file = $_FILES['file'] ?? null;
if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    exit("Error uploading file.");
}

// 1. Size limit: 10 MB
if ($file['size'] > 10 * 1024 * 1024) {
    exit("File is too large (max 10 MB).");
}

// 2. Allowed types, checked by extension AND by what the file really contains
$allowed = [
    'pdf'  => ['application/pdf'],
    'png'  => ['image/png'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'gif'  => ['image/gif'],
    'txt'  => ['text/plain'],
    'doc'  => ['application/msword', 'application/CDFV2'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    'ppt'  => ['application/vnd.ms-powerpoint', 'application/CDFV2'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
    'xls'  => ['application/vnd.ms-excel', 'application/CDFV2'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
];
$ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

if (!isset($allowed[$ext]) || !in_array($mime, $allowed[$ext], true)) {
    exit("This file type is not allowed. Allowed: " . implode(', ', array_keys($allowed)));
}

// 3. Random name chosen by the server, never by the uploader
$filename = "file_" . bin2hex(random_bytes(12)) . "." . $ext;
$filePath = "uploads/" . $filename;
if (!move_uploaded_file($file['tmp_name'], __DIR__ . "/" . $filePath)) {
    exit("Error saving file.");
}

// 4. Save as a file-link message. The path is ours and the name is escaped,
//    and the chat page only shows links that match this exact format.
$originalName = htmlspecialchars(mb_substr(basename($file['name']), 0, 150), ENT_QUOTES, 'UTF-8');
$message = "<a href='" . $filePath . "' target='_blank'>📎 " . $originalName . "</a>";

$stmt = $conn->prepare("INSERT INTO messages (group_id, user_id, message) VALUES (?, ?, ?)");
$stmt->bind_param("iis", $group_id, $user_id, $message);
$stmt->execute();

echo "File uploaded.";
