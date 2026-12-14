<?php
session_start();
header('Content-Type: application/json');
require 'connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

$current_user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$group_id = intval($_POST['group_id'] ?? 0);

if (!$group_id || !$action) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    exit;
}

// Confirm the requester is a member of this group and get their role
$stmt = $conn->prepare("SELECT role FROM group_members WHERE group_id = ? AND user_id = ?");
$stmt->bind_param("ii", $group_id, $current_user_id);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$me) {
    echo json_encode(['success' => false, 'error' => 'You are not a member of this group']);
    exit;
}
$isAdmin = $me['role'] === 'admin';

// Group + creator info
$stmt = $conn->prepare("SELECT created_by, privacy FROM groups WHERE group_id = ?");
$stmt->bind_param("i", $group_id);
$stmt->execute();
$group = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$group) {
    echo json_encode(['success' => false, 'error' => 'Group not found']);
    exit;
}

switch ($action) {

    // Generate (or regenerate) the invite link. Regenerating invalidates the old one.
    case 'generate_invite':
        if (!$isAdmin) {
            echo json_encode(['success' => false, 'error' => 'Only admins can generate invite links']);
            exit;
        }
        $code = bin2hex(random_bytes(12));
        $stmt = $conn->prepare("UPDATE groups SET invite_code = ? WHERE group_id = ?");
        $stmt->bind_param("si", $code, $group_id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true, 'invite_code' => $code]);
        break;

    // Flip public <-> private
    case 'toggle_privacy':
        if (!$isAdmin) {
            echo json_encode(['success' => false, 'error' => 'Only admins can change group privacy']);
            exit;
        }
        $newPrivacy = ($group['privacy'] === 'public') ? 'private' : 'public';
        $stmt = $conn->prepare("UPDATE groups SET privacy = ? WHERE group_id = ?");
        $stmt->bind_param("si", $newPrivacy, $group_id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true, 'privacy' => $newPrivacy]);
        break;

    // Promote a member to admin, or demote an admin back to member
    case 'set_role':
        if (!$isAdmin) {
            echo json_encode(['success' => false, 'error' => 'Only admins can change roles']);
            exit;
        }
        $target_user_id = intval($_POST['target_user_id'] ?? 0);
        $role = $_POST['role'] ?? '';

        if (!in_array($role, ['admin', 'member'], true)) {
            echo json_encode(['success' => false, 'error' => 'Invalid role']);
            exit;
        }
        if ($target_user_id === (int)$group['created_by']) {
            echo json_encode(['success' => false, 'error' => "The group creator's role can't be changed"]);
            exit;
        }
        if ($target_user_id === $current_user_id) {
            echo json_encode(['success' => false, 'error' => 'You cannot change your own role']);
            exit;
        }

        $stmt = $conn->prepare("UPDATE group_members SET role = ? WHERE group_id = ? AND user_id = ?");
        $stmt->bind_param("sii", $role, $group_id, $target_user_id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true]);
        break;

    // Admin removes another member from the group
    case 'remove_member':
        if (!$isAdmin) {
            echo json_encode(['success' => false, 'error' => 'Only admins can remove members']);
            exit;
        }
        $target_user_id = intval($_POST['target_user_id'] ?? 0);

        if ($target_user_id === (int)$group['created_by']) {
            echo json_encode(['success' => false, 'error' => 'The group creator cannot be removed']);
            exit;
        }
        if ($target_user_id === $current_user_id) {
            echo json_encode(['success' => false, 'error' => 'Use "Leave Group" to remove yourself']);
            exit;
        }

        $stmt = $conn->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $group_id, $target_user_id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true]);
        break;

    // Any member (except the creator) can leave voluntarily
    case 'leave_group':
        if ($current_user_id === (int)$group['created_by']) {
            echo json_encode(['success' => false, 'error' => 'As the group creator, you cannot leave. Delete the group instead, or transfer ownership first.']);
            exit;
        }
        $stmt = $conn->prepare("DELETE FROM group_members WHERE group_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $group_id, $current_user_id);
        $stmt->execute();
        $stmt->close();
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
}