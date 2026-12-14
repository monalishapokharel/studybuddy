<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// CSRF token (generate once per session)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

function valid_csrf($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

// GET USER (fetched early so it's available to every branch below)
$stmt = $conn->prepare("SELECT * FROM users WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    // Account no longer exists (e.g. already deleted) — kill session
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit();
}

$errors = [];
$message = isset($_GET['updated']) ? "Profile Updated Successfully!" : "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!valid_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid or expired form submission. Please try again.";
    }

    // ---------- DELETE ACCOUNT ----------
    elseif (isset($_POST['delete_account'])) {

        // Remove avatar file if it's not the default
        if (!empty($user['avatar']) && $user['avatar'] !== "uploads/default.png" && file_exists($user['avatar'])) {
            unlink($user['avatar']);
        }

        // Remove dependent rows first (in case there's no ON DELETE CASCADE)
        $stmt = $conn->prepare("DELETE FROM group_members WHERE user_id=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // Remove the user row itself
        $stmt = $conn->prepare("DELETE FROM users WHERE user_id=?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        // Kill the session completely
        $_SESSION = [];
        session_destroy();

        header("Location: login.php?deleted=1");
        exit();
    }

    // ---------- UPDATE PROFILE ----------
    else {

        $first_name = trim($_POST['first_name'] ?? '');
        $last_name  = trim($_POST['last_name'] ?? '');
        $nickname   = trim($_POST['nickname'] ?? '');
        $bio        = trim($_POST['bio'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');
        $address    = trim($_POST['address'] ?? '');
        $interests  = trim($_POST['interests'] ?? '');

        // Avatar Upload
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {

            $allowed_ext  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $allowed_mime = [
                'image/jpeg', 'image/png', 'image/gif', 'image/webp'
            ];
            $max_size = 5 * 1024 * 1024; // 5MB

            $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));

            $finfo    = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $_FILES['avatar']['tmp_name']);
            finfo_close($finfo);

            if (!in_array($ext, $allowed_ext) || !in_array($mimeType, $allowed_mime)) {
                $errors[] = "Avatar must be a JPG, PNG, GIF, or WEBP image.";
            } elseif ($_FILES['avatar']['size'] > $max_size) {
                $errors[] = "Avatar must be smaller than 5MB.";
            } elseif (getimagesize($_FILES['avatar']['tmp_name']) === false) {
                $errors[] = "Uploaded file is not a valid image.";
            } else {

                if (!is_dir('uploads')) {
                    mkdir('uploads', 0755, true);
                }

                // Delete old custom avatar before saving the new one
                if (!empty($user['avatar']) && $user['avatar'] !== "uploads/default.png" && file_exists($user['avatar'])) {
                    unlink($user['avatar']);
                }

                $file = "uploads/avatar_" . $user_id . "_" . time() . "." . $ext;

                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $file)) {
                    $stmt = $conn->prepare("UPDATE users SET avatar=? WHERE user_id=?");
                    $stmt->bind_param("si", $file, $user_id);
                    $stmt->execute();
                } else {
                    $errors[] = "Failed to upload avatar. Please try again.";
                }
            }
        }

        if (empty($errors)) {
            $stmt = $conn->prepare(
                "UPDATE users SET
                    first_name=?,
                    last_name=?,
                    nickname=?,
                    bio=?,
                    phone=?,
                    address=?,
                    interests=?
                 WHERE user_id=?"
            );

            $stmt->bind_param(
                "sssssssi",
                $first_name,
                $last_name,
                $nickname,
                $bio,
                $phone,
                $address,
                $interests,
                $user_id
            );

            $stmt->execute();

            // Redirect so a page refresh doesn't resubmit the form
            header("Location: profile.php?updated=1");
            exit();
        }
    }

    // Re-fetch user in case anything changed before we hit an error branch
    $stmt = $conn->prepare("SELECT * FROM users WHERE user_id=?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
}

// PROFILE COMPLETION
$completed = 0;
$total = 6;

if (!empty($user['avatar'])) $completed++;
if (!empty($user['bio'])) $completed++;
if (!empty($user['phone'])) $completed++;
if (!empty($user['nickname'])) $completed++;
if (!empty($user['address'])) $completed++;
if (!empty($user['interests'])) $completed++;

$progress = ($completed / $total) * 100;

// GROUP COUNT
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM group_members
     WHERE user_id=?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$group = $stmt->get_result()->fetch_assoc();

$avatar = !empty($user['avatar'])
    ? $user['avatar']
    : "uploads/default.png";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StudyBuddy Profile</title>

    <link rel="stylesheet" href="profile.css?v=6">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="theme.css?v=1">
    <link rel="stylesheet" href="mobile.css?v=5">
</head>

<body class="has-topbar">

<header>
    <div class="logo">STUDYBUDDY</div>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="my_groups.php">My Groups</a>
        <a href="join_groups.php">Join Groups</a>
        <a href="profile.php" class="active">Profile</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <div class="cover"></div>

    <div class="profile-header">

        <div class="avatar-wrap">
            <img src="<?= htmlspecialchars($avatar) ?>"
                 alt="Profile Picture"
                 class="avatar"
                 onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 120 120%27%3E%3Ccircle cx=%2760%27 cy=%2760%27 r=%2760%27 fill=%27%23e8ddd0%27/%3E%3Ccircle cx=%2760%27 cy=%2745%27 r=%2722%27 fill=%27%23b8a191%27/%3E%3Cpath d=%27M20 106c5-25 30-38 40-38s35 13 40 38%27 fill=%27%23b8a191%27/%3E%3C/svg%3E';">
        </div>

        <div class="name">
            <?= htmlspecialchars($user['first_name'] . " " . $user['last_name']) ?>
        </div>

        <div class="email">
            <?= htmlspecialchars($user['email']) ?>
        </div>

    </div>

    <div class="profile-body">

        <p class="completion-text">
            Profile Completion: <strong><?= round($progress) ?>%</strong>
        </p>

        <div class="progress">
            <div class="progress-fill"
                 style="width: <?= $progress ?>%;">
            </div>
        </div>

        <div class="stats">

            <div class="card">
                <h2><?= $group['total'] ?></h2>
                <p>Groups Joined</p>
            </div>

            <div class="card">
                <h2><?= $completed ?>/6</h2>
                <p>Completed</p>
            </div>

            <div class="card">
                <h2>
                    <?= date("M Y", strtotime($user['joined_date'])) ?>
                </h2>
                <p>Joined</p>
            </div>

        </div>

        <?php if ($message): ?>
            <div class="message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="message error">
                <?php foreach ($errors as $error): ?>
                    <div><?= htmlspecialchars($error) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST"
              enctype="multipart/form-data"
              class="form"
              id="profileForm">

            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">

            <div class="upload">
                <label for="avatarInput">Profile Picture</label>
                <input type="file"
                       id="avatarInput"
                       name="avatar"
                       accept="image/*">
            </div>

            <div class="field">
                <label>First Name</label>
                <input
                    type="text"
                    name="first_name"
                    value="<?= htmlspecialchars($user['first_name']) ?>"
                    placeholder="First Name">
            </div>

            <div class="field">
                <label>Last Name</label>
                <input
                    type="text"
                    name="last_name"
                    value="<?= htmlspecialchars($user['last_name']) ?>"
                    placeholder="Last Name">
            </div>

            <div class="field">
                <label>Nickname</label>
                <input
                    type="text"
                    name="nickname"
                    value="<?= htmlspecialchars($user['nickname']) ?>"
                    placeholder="Nickname">
            </div>

            <div class="field">
                <label>Phone</label>
                <input
                    type="text"
                    name="phone"
                    value="<?= htmlspecialchars($user['phone']) ?>"
                    placeholder="Phone">
            </div>

            <div class="field span-2">
                <label>Bio</label>
                <textarea
                    name="bio"
                    placeholder="About yourself"><?= htmlspecialchars($user['bio']) ?></textarea>
            </div>

            <div class="field">
                <label>Address</label>
                <input
                    type="text"
                    name="address"
                    value="<?= htmlspecialchars($user['address']) ?>"
                    placeholder="Address">
            </div>

            <div class="field">
                <label>Interests</label>
                <input
                    type="text"
                    name="interests"
                    value="<?= htmlspecialchars($user['interests']) ?>"
                    placeholder="PHP, SQL, AI...">
            </div>

        </form>

        <?php
        $tags = array_filter(array_map('trim', explode(",", $user['interests'] ?? '')));
        if (!empty($tags)):
        ?>
            <div class="tags">
                <?php foreach ($tags as $tag): ?>
                    <span class="tag"><?= htmlspecialchars($tag) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Hidden form used only to submit the delete-account action -->
        <form method="POST"
              id="deleteForm"
              onsubmit="return confirm('Are you absolutely sure you want to delete your account? This cannot be undone.');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token) ?>">
            <input type="hidden" name="delete_account" value="1">
        </form>

        <div class="action-grid">

            <button type="submit" form="profileForm" class="grid-btn update-btn">
                Update Profile
            </button>

            <button type="submit" form="deleteForm" class="grid-btn delete-btn">
                Delete Account
            </button>

            <a href="dashboard.php" class="grid-btn dashboard-btn">
                Back to Dashboard
            </a>

            <a href="logout.php" class="grid-btn logout-btn">
                Logout
            </a>

        </div>

    </div>

</div>

</body>
</html>