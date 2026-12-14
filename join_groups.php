<?php
session_start();
require 'connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle join request
if (isset($_GET['join'])) {
    $group_id = intval($_GET['join']);

    $groupCheck = $conn->prepare("SELECT privacy FROM groups WHERE group_id = ?");
    $groupCheck->bind_param("i", $group_id);
    $groupCheck->execute();
    $groupRow = $groupCheck->get_result()->fetch_assoc();
    $groupCheck->close();

    if (!$groupRow) {
        $message = "That group no longer exists.";
    } elseif ($groupRow['privacy'] === 'private') {
        $message = "This is a private group — ask an admin for an invite link to join.";
    } else {
        $check = $conn->prepare("SELECT * FROM group_members WHERE group_id = ? AND user_id = ?");
        $check->bind_param("ii", $group_id, $user_id);
        $check->execute();
        $checkResult = $check->get_result();

        if ($checkResult->num_rows == 0) {
            $insert = $conn->prepare("INSERT INTO group_members (group_id, user_id, joined_at) VALUES (?, ?, NOW())");
            $insert->bind_param("ii", $group_id, $user_id);
            $insert->execute();
            $message = "Successfully joined the group!";
        } else {
            $message = "You already joined this group.";
        }
    }
}

// Search term (optional)
$search = trim($_GET['search'] ?? '');

/* -------------------------------------------------
   RECOMMENDED GROUPS (based on user's interests
   from profile.php)
------------------------------------------------- */
$recommended = [];
$hasInterests = false;

$interestStmt = $conn->prepare("SELECT interests FROM users WHERE user_id = ?");
$interestStmt->bind_param("i", $user_id);
$interestStmt->execute();
$interestRow = $interestStmt->get_result()->fetch_assoc();
$interestStmt->close();

$interestList = [];
if (!empty($interestRow['interests'])) {
    $interestList = array_filter(array_map('trim', explode(',', $interestRow['interests'])));
    $hasInterests = !empty($interestList);
}

if ($hasInterests) {
    $scoreParts = [];
    $params = [];
    $types = "";

    foreach ($interestList as $interest) {
        $scoreParts[] = "(CASE WHEN g.group_name LIKE ? OR g.description LIKE ? THEN 1 ELSE 0 END)";
        $likeTerm = "%" . $interest . "%";
        $params[] = $likeTerm;
        $params[] = $likeTerm;
        $types .= "ss";
    }

    $scoreSql = implode(" + ", $scoreParts);

    $recSql = "
        SELECT g.group_id, g.group_name, g.description, u.first_name, u.last_name,
               ($scoreSql) AS relevance
        FROM groups g
        JOIN users u ON g.created_by = u.user_id
        WHERE g.privacy = 'public'
        AND g.group_id NOT IN (
            SELECT group_id FROM group_members WHERE user_id = ?
        )
        HAVING relevance > 0
        ORDER BY relevance DESC
        LIMIT 6
    ";

    $params[] = $user_id;
    $types .= "i";

    $recStmt = $conn->prepare($recSql);
    $recStmt->bind_param($types, ...$params);
    $recStmt->execute();
    $recResult = $recStmt->get_result();
    $recommended = $recResult->fetch_all(MYSQLI_ASSOC);
    $recStmt->close();
}

$recommendedIds = array_column($recommended, 'group_id');

/* -------------------------------------------------
   MAIN GROUP LIST (with optional search filter)
------------------------------------------------- */
if ($search !== '') {
    $sql = "SELECT g.group_id, g.group_name, g.description, u.first_name, u.last_name
            FROM groups g
            JOIN users u ON g.created_by = u.user_id
            WHERE g.privacy = 'public'
            AND g.group_id NOT IN (
                SELECT group_id FROM group_members WHERE user_id = ?
            )
            AND (g.group_name LIKE ? OR g.description LIKE ?)
            ORDER BY g.group_name";
    $stmt = $conn->prepare($sql);
    $likeTerm = "%" . $search . "%";
    $stmt->bind_param("iss", $user_id, $likeTerm, $likeTerm);
} else {
    $sql = "SELECT g.group_id, g.group_name, g.description, u.first_name, u.last_name
            FROM groups g
            JOIN users u ON g.created_by = u.user_id
            WHERE g.privacy = 'public'
            AND g.group_id NOT IN (
                SELECT group_id FROM group_members WHERE user_id = ?
            )
            ORDER BY g.group_name";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$result = $stmt->get_result();
$allGroups = $result->fetch_all(MYSQLI_ASSOC);

// Don't repeat groups already shown in the Recommended section
if ($search === '' && !empty($recommendedIds)) {
    $allGroups = array_filter($allGroups, function ($g) use ($recommendedIds) {
        return !in_array($g['group_id'], $recommendedIds);
    });
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Join Groups - StudyBuddy</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="join_groups.css?v=7">
    <link rel="stylesheet" href="mobile.css?v=1">
</head>
<body>

<header>
    <div class="logo">STUDYBUDDY</div>
    <nav>
        <a href="dashboard.php">Dashboard</a>
        <a href="my_groups.php">My Groups</a>
        <a class="active" href="join_groups.php">Join Groups</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="page">

    <div class="page-header">
        <div>
            <h2>Join Groups</h2>
            <p class="page-subtitle">Discover study groups to collaborate with</p>
        </div>
        <a href="create_group.php" class="btn-primary">+ Create Group</a>
    </div>

    <?php if (isset($message)): ?>
        <p class="info-message"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <!-- SEARCH BAR -->
    <form method="GET" action="join_groups.php" class="search-form">
        <input
            type="text"
            name="search"
            placeholder="Search groups by name or description..."
            value="<?= htmlspecialchars($search) ?>"
        >
        <button type="submit" class="search-btn">Search</button>
        <?php if ($search !== ''): ?>
            <a href="join_groups.php" class="clear-search">Clear</a>
        <?php endif; ?>
    </form>

    <!-- RECOMMENDED FOR YOU -->
    <?php if (empty($search) && !$hasInterests): ?>
        <p class="no-groups">
            Add some interests on your <a href="profile.php">profile</a> to get personalized group recommendations!
        </p>
    <?php elseif (empty($search) && !empty($recommended)): ?>
        <section class="recommended-section">
            <div class="panel-header">
                <h3>Recommended for You</h3>
                <span class="recommend-sub">Based on your interests</span>
            </div>
            <div class="groups-grid">
                <?php foreach ($recommended as $group): ?>
                    <div class="group-box recommended">
                        <span class="match-badge">★ Match</span>
                        <div class="group-icon"><?= strtoupper(substr($group['group_name'], 0, 50)) ?></div>
                        <h3><?= htmlspecialchars($group['group_name']) ?></h3>
                        <p class="group-desc"><?= htmlspecialchars($group['description'] ?: 'No description') ?></p>
                        <p class="group-creator">Created by <?= htmlspecialchars($group['first_name'] . ' ' . $group['last_name']) ?></p>
                        <a href="join_groups.php?join=<?= $group['group_id'] ?>" class="join-btn">Join Group</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- ALL / SEARCH RESULTS -->
    <div class="panel-header">
        <h3><?= $search !== '' ? 'Search Results' : 'All Groups' ?></h3>
    </div>

    <?php if (!empty($allGroups)): ?>
        <div class="groups-grid">
            <?php foreach ($allGroups as $group): ?>
                <div class="group-box">
                    <div class="group-icon"><?= strtoupper(substr($group['group_name'], 0, 50)) ?></div>
                    <h3><?= htmlspecialchars($group['group_name']) ?></h3>
                    <p class="group-desc"><?= htmlspecialchars($group['description'] ?: 'No description') ?></p>
                    <p class="group-creator">Created by <?= htmlspecialchars($group['first_name'] . ' ' . $group['last_name']) ?></p>
                    <a href="join_groups.php?join=<?= $group['group_id'] ?>" class="join-btn">Join Group</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="no-groups">
            <?= $search !== '' ? 'No groups match your search.' : "You've already joined all available groups!" ?>
        </p>
    <?php endif; ?>

</main>

</body>
</html>