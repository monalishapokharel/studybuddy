```php
<?php

session_start();
require 'connect.php';


// Check if the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


// Get the logged-in user's ID
$user_id = $_SESSION['user_id'];


// Delete group
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_group'])) {

    // Get the group ID that the user wants to delete
    $group_id_to_delete = intval($_POST['delete_group_id']);


    // Check who created the group
    $check_creator_stmt = $conn->prepare(
        "SELECT created_by FROM groups WHERE group_id = ?"
    );

    $check_creator_stmt->bind_param("i", $group_id_to_delete);
    $check_creator_stmt->execute();

    $check_creator_result = $check_creator_stmt->get_result();


    // Make sure the group exists
    if ($check_creator_result->num_rows === 1) {

        $row = $check_creator_result->fetch_assoc();


        // Only the group creator can delete the group
        if ($row['created_by'] == $user_id) {

            // Delete all members of the group first
            $del_members_stmt = $conn->prepare(
                "DELETE FROM group_members WHERE group_id = ?"
            );

            $del_members_stmt->bind_param("i", $group_id_to_delete);
            $del_members_stmt->execute();
            $del_members_stmt->close();


            // Delete the group itself
            $del_group_stmt = $conn->prepare(
                "DELETE FROM groups WHERE group_id = ?"
            );

            $del_group_stmt->bind_param("i", $group_id_to_delete);


            if ($del_group_stmt->execute()) {

                // Go back to My Groups after successful deletion
                header("Location: my_groups.php");
                exit();

            } else {

                $deleteError = "Error deleting group: " . $conn->error;
            }

            $del_group_stmt->close();

        } else {

            // User is not the creator
            $deleteError = "You do not have permission to delete this group.";
        }
    }

    $check_creator_stmt->close();
}


// Get search text from the URL
$search = trim($_GET['search'] ?? '');


// Get groups created or joined by the user
if ($search !== '') {

    // Search version of the query
    $query = "
        SELECT DISTINCT
            g.group_id,
            g.group_name,
            g.description,
            u.first_name,
            u.last_name,
            g.created_by
        FROM groups g
        JOIN users u ON g.created_by = u.user_id
        LEFT JOIN group_members m ON g.group_id = m.group_id
        WHERE (g.created_by = ? OR m.user_id = ?)
        AND (g.group_name LIKE ? OR g.description LIKE ?)
        ORDER BY g.group_name
    ";

    $stmt = $conn->prepare($query);

    // Add % around search text for partial matching
    $likeTerm = "%" . $search . "%";

    // Pass user IDs and search text to the query
    $stmt->bind_param(
        "iiss",
        $user_id,
        $user_id,
        $likeTerm,
        $likeTerm
    );

} else {

    // Query without search
    $query = "
        SELECT DISTINCT
            g.group_id,
            g.group_name,
            g.description,
            u.first_name,
            u.last_name,
            g.created_by
        FROM groups g
        JOIN users u ON g.created_by = u.user_id
        LEFT JOIN group_members m ON g.group_id = m.group_id
        WHERE g.created_by = ? OR m.user_id = ?
        ORDER BY g.group_name
    ";

    $stmt = $conn->prepare($query);

    // Pass the logged-in user's ID
    $stmt->bind_param("ii", $user_id, $user_id);
}


// Run the query
$stmt->execute();


// Get all matching groups
$result = $stmt->get_result();
$groups = $result->fetch_all(MYSQLI_ASSOC);

$stmt->close();

?>

<!DOCTYPE html>
<html>

<head>

    <!-- Page title -->
    <title>My Groups - StudyBuddy</title>

    <!-- Import Poppins font -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
          rel="stylesheet">

    <!-- Connect the CSS file -->
    <link rel="stylesheet" href="my_groups.css?v=2">

</head>

<body>


<!-- Header -->
<header>

    <!-- StudyBuddy logo -->
    <div class="logo">STUDYBUDDY</div>


    <!-- Navigation -->
    <nav>

        <a href="dashboard.php">Dashboard</a>

        <!-- Current page -->
        <a class="active" href="my_groups.php">My Groups</a>

        <a href="join_groups.php">Join Groups</a>
        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>

    </nav>

</header>


<main class="page">


    <!-- Page heading -->
    <div class="page-header">

        <div>

            <h2>My Groups</h2>

            <p class="page-subtitle">
                Groups you've created or joined
            </p>

        </div>


        <!-- Create group button -->
        <a href="create_group.php" class="btn-primary">
            + Create Group
        </a>

    </div>


    <!-- Search form -->
    <form method="GET"
          action="my_groups.php"
          class="search-form">

        <input
            type="text"
            name="search"
            placeholder="Search your groups..."
            value="<?= htmlspecialchars($search) ?>"
        >

        <button type="submit" class="search-btn">
            Search
        </button>


        <!-- Show Clear button only when a search is active -->
        <?php if ($search !== ''): ?>

            <a href="my_groups.php" class="clear-search">
                Clear
            </a>

        <?php endif; ?>

    </form>


    <!-- Show deletion error -->
    <?php if (isset($deleteError)): ?>

        <p class="error-message">
            <?= htmlspecialchars($deleteError) ?>
        </p>

    <?php endif; ?>


    <!-- Show groups if the user has any -->
    <?php if (!empty($groups)): ?>

        <div class="groups-grid">

            <!-- Loop through each group -->
            <?php foreach ($groups as $group): ?>

                <div class="group-box">


                    <!-- First letter of group name -->
                    <div class="group-icon">
                        <?= strtoupper(
                            substr($group['group_name'], 0, 1)
                        ) ?>
                    </div>


                    <!-- Group name -->
                    <h3>
                        <?= htmlspecialchars($group['group_name']) ?>
                    </h3>


                    <!-- Group description -->
                    <p class="group-desc">
                        <?= nl2br(
                            htmlspecialchars(
                                $group['description'] ?: 'No description'
                            )
                        ) ?>
                    </p>


                    <!-- Group creator -->
                    <p class="group-creator">
                        Created by
                        <?= htmlspecialchars(
                            $group['first_name'] . ' ' . $group['last_name']
                        ) ?>
                    </p>


                    <!-- Group buttons -->
                    <div class="group-actions">

                        <!-- Open group chat -->
                        <a
                            class="open-chat"
                            href="group_chat.php?group_id=<?= urlencode($group['group_id']) ?>"
                        >
                            Open Chat
                        </a>


                        <!-- Only the creator can delete the group -->
                        <?php if ($group['created_by'] == $user_id): ?>

                            <form
                                method="POST"
                                action=""
                                onsubmit="return confirm(
                                    'Are you sure you want to delete this group?'
                                );"
                            >

                                <!-- Store the group ID for deletion -->
                                <input
                                    type="hidden"
                                    name="delete_group_id"
                                    value="<?= htmlspecialchars($group['group_id']) ?>"
                                >


                                <!-- Delete button -->
                                <button
                                    type="submit"
                                    name="delete_group"
                                    class="delete-btn"
                                >
                                    Delete
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>


    <?php else: ?>

        <!-- Message when no groups are found -->
        <p class="no-groups">

            <?= $search !== ''
                ? 'No groups match your search.'
                : "You haven't joined or created any groups yet. <a href='join_groups.php'>Find one →</a>"
            ?>

        </p>

    <?php endif; ?>

</main>

</body>
</html>
```
