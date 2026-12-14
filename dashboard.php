
<?php

// I start the session because I need to know which user is currently logged in.
session_start();

// I include the database connection file so this page can communicate with MySQL.
require 'connect.php';


// I check whether the user is logged in.
// If there is no user_id stored in the session, the user is not authenticated.
if (!isset($_SESSION['user_id'])) {

    // I redirect the user back to the login page.
    header("Location: login.php");

    // I stop the script so the rest of the dashboard does not execute.
    exit();
}


// I store the logged-in user's ID in a variable.
// I use this ID in the database queries below.
$user_id = $_SESSION['user_id'];

// GET CURRENT USER INFORMATION
// I prepare a SQL query to get the current user's first name,
// last name and profile picture from the users table.
$stmt = $conn->prepare(
    "SELECT first_name, last_name, avatar
     FROM users
     WHERE user_id = ?"
);

// I replace the ? with the logged-in user's ID.
// "i" means the value is an integer.
$stmt->bind_param("i", $user_id);

// I execute the SQL query.
$stmt->execute();

// I get the result and convert the first row into an associative array.
$currentUser = $stmt->get_result()->fetch_assoc();

// I close the prepared statement because I am finished using it.
$stmt->close();


// I check whether the user has uploaded an avatar.
// If not, I use a default profile picture.
$avatar = !empty($currentUser['avatar'])
    ? $currentUser['avatar']
    : 'uploads/default.png';



// STATISTICS: GROUPS JOINED

// I count how many groups the current user has joined.
// The group_members table stores the relationship between users and groups.
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM group_members
     WHERE user_id = ?"
);

// I provide the logged-in user's ID.
$stmt->bind_param("i", $user_id);

// I run the query.
$stmt->execute();

// I get the total number from the result.
$groupsJoined = $stmt->get_result()->fetch_assoc()['total'];

// I close the statement.
$stmt->close();

// STATISTICS: GROUPS CREATED
// I count how many study groups were created by the current user.
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM groups
     WHERE created_by = ?"
);

// I provide the user's ID.
$stmt->bind_param("i", $user_id);

// I execute the query.
$stmt->execute();

// I store the number of groups created by the user.
$groupsCreated = $stmt->get_result()->fetch_assoc()['total'];

// I close the statement.
$stmt->close();

// STATISTICS: MESSAGES SENT


// I count how many messages the current user has sent.
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM messages
     WHERE user_id = ?"
);

// I provide the logged-in user's ID.
$stmt->bind_param("i", $user_id);

// I execute the query.
$stmt->execute();

// I store the total number of messages.
$messagesSent = $stmt->get_result()->fetch_assoc()['total'];

// I close the statement.
$stmt->close();


// RECENT GROUPS

// I get up to 3 groups connected to the current user.
// A group is included if the user created it OR joined it.
$stmt = $conn->prepare(
    "SELECT DISTINCT
            g.group_id,
            g.group_name,
            g.description
     FROM groups g
     LEFT JOIN group_members m
            ON g.group_id = m.group_id
     WHERE g.created_by = ? OR m.user_id = ?
     ORDER BY g.group_id DESC
     LIMIT 3"
);

// There are two ? placeholders, so I provide the user ID twice.
// "ii" means both values are integers.
$stmt->bind_param("ii", $user_id, $user_id);

// I execute the query.
$stmt->execute();

// I get all matching groups and store them in an array.
$recentGroups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// I close the statement.
$stmt->close();


// RECENT ACTIVITY

// I get the latest 5 messages from groups that the current user belongs to.
//
// I join:
// messages -> groups -> users
//
// This allows me to display the message,
// group name, and the name of the person who sent it.
$stmt = $conn->prepare(
    "SELECT
        m.message,
        m.sent_at,
        g.group_name,
        g.group_id,
        u.first_name,
        u.last_name
     FROM messages m
     JOIN groups g
          ON m.group_id = g.group_id
     JOIN users u
          ON m.user_id = u.user_id
     WHERE m.group_id IN (
         SELECT group_id
         FROM group_members
         WHERE user_id = ?
     )
     ORDER BY m.sent_at DESC
     LIMIT 5"
);

// I provide the logged-in user's ID.
$stmt->bind_param("i", $user_id);

// I execute the query.
$stmt->execute();

// I store the last 5 activities in an array.
$recentActivity = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// I close the statement.
$stmt->close();

?>
```

```html
<!DOCTYPE html>
<html lang="en">

<head>

    <!-- I set UTF-8 so the page can correctly display different characters. -->
    <meta charset="UTF-8" />

    <!-- I make the page responsive on different screen sizes. -->
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <!-- This is the title shown in the browser tab. -->
    <title>Dashboard - StudyBuddy</title>

    <!-- I import the Poppins font from Google Fonts. -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
          rel="stylesheet" />

    <!-- This is my CSS file for styling the dashboard. -->
    <link rel="stylesheet" href="dashboard.css?v=2" />

</head>


<body>


<!-- HEADER / NAVIGATION -->

<header>

    <!-- StudyBuddy logo -->
    <div class="logo">STUDYBUDDY</div>

    <!-- Navigation links -->
    <nav>

        <!-- Current page -->
        <a href="dashboard.php" class="active">Dashboard</a>

        <!-- Page showing the user's groups -->
        <a href="my_groups.php">My Groups</a>

        <!-- Page for finding and joining groups -->
        <a href="join_groups.php">Join Groups</a>

        <!-- User profile page -->
        <a href="profile.php">Profile</a>

        <!-- Logout page -->
        <a href="logout.php">Logout</a>

    </nav>

</header>


<main class="page">


<!--  WELCOME BANNER -->

<section class="welcome-banner">

    <div class="avatar-wrap">

        <!--
            I display the user's uploaded avatar here.

            htmlspecialchars() makes the output safer before displaying it.
            If the image cannot be loaded, I use a default SVG avatar.
        -->
        <img src="<?= htmlspecialchars($avatar) ?>"
             alt="avatar"
             class="welcome-avatar"
             onerror="this.onerror=null;this.src='data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 120 120%27%3E%3Ccircle cx=%2760%27 cy=%2760%27 r=%2760%27 fill=%27%23e8ddd0%27/%3E%3Ccircle cx=%2760%27 cy=%2745%27 r=%2722%27 fill=%27%23b8a191%27/%3E%3Cpath d=%27M20 106c5-25 30-38 40-38s35 13 40 38%27 fill=%27%23b8a191%27/%3E%3C/svg%3E';">

    </div>


    <div>

        <!--
            I display the logged-in user's first name dynamically.
            I get this name from the users table.
        -->
        <h1>
            Welcome back, <?= htmlspecialchars($currentUser['first_name']) ?>!
        </h1>

        <p>
            Ready to keep the momentum going with your study groups?
        </p>

    </div>


    <!-- Button that takes the user to the create-group page. -->
    <a href="create_group.php" class="btn-primary welcome-cta">
        + Create Group
    </a>

</section>


<!-- STATISTICS-->

<section class="stats-row">


    <!-- Number of groups the user joined -->
    <div class="stat-card">

        <!-- The PHP variable contains the number retrieved from MySQL. -->
        <span class="stat-number">
            <?= $groupsJoined ?>
        </span>

        <span class="stat-label">
            Groups Joined
        </span>

    </div>


    <!-- Number of groups the user created -->
    <div class="stat-card">

        <span class="stat-number">
            <?= $groupsCreated ?>
        </span>

        <span class="stat-label">
            Groups Created
        </span>

    </div>


    <!-- Number of messages the user has sent -->
    <div class="stat-card">

        <span class="stat-number">
            <?= $messagesSent ?>
        </span>

        <span class="stat-label">
            Messages Sent
        </span>

    </div>

</section>


<!-- DASHBOARD CONTENT -->

<div class="dashboard-grid">


    <!--  RECENT GROUPS= -->

    <section class="panel">

        <div class="panel-header">

            <h2>Your Groups</h2>

            <!-- Link to view all groups -->
            <a href="my_groups.php" class="panel-link">
                View all →
            </a>

        </div>


        <!--
            I check whether the user has any groups.
            If the array is not empty, I display the groups.
        -->
        <?php if (!empty($recentGroups)): ?>


            <div class="group-list">


                <!--
                    I loop through each group returned from the database.
                -->
                <?php foreach ($recentGroups as $g): ?>


                    <!--
                        Clicking the group sends its group_id
                        to group_chat.php through the URL.
                    -->
                    <a href="group_chat.php?group_id=<?= $g['group_id'] ?>"
                       class="group-list-item">


                        <!--
                            I take the first letter of the group name
                            and convert it to uppercase to create a simple icon.
                        -->
                        <div class="group-icon">
                            <?= strtoupper(substr($g['group_name'], 0, 1)) ?>
                        </div>


                        <div class="group-list-info">


                            <!-- Display the group name -->
                            <span class="group-list-name">
                                <?= htmlspecialchars($g['group_name']) ?>
                            </span>


                            <!--
                                Display the group description.
                                If there is no description, I show "No description".
                            -->
                            <span class="group-list-desc">
                                <?= htmlspecialchars(
                                    $g['description'] ?: 'No description'
                                ) ?>
                            </span>


                        </div>

                    </a>


                <?php endforeach; ?>


            </div>


        <?php else: ?>


            <!--
                If the user has no groups, I show a helpful message
                with a link to find a group.
            -->
            <p class="empty-state">
                You haven't joined any groups yet.
                <a href="join_groups.php">Find one →</a>
            </p>


        <?php endif; ?>

    </section>



    <!--  RECENT ACTIVITY -->

    <section class="panel">


        <div class="panel-header">

            <h2>Recent Activity</h2>

        </div>


        <!-- Check whether there is any recent activity. -->
        <?php if (!empty($recentActivity)): ?>


            <div class="activity-list">


                <!-- Loop through the recent messages. -->
                <?php foreach ($recentActivity as $a): ?>


                    <!--
                        Clicking an activity takes the user
                        to the related group chat.
                    -->
                    <a href="group_chat.php?group_id=<?= $a['group_id'] ?>"
                       class="activity-item">


                        <!-- Small visual activity indicator -->
                        <div class="activity-dot"></div>


                        <div class="activity-text">


                            <!-- Display the sender's first name -->
                            <strong>
                                <?= htmlspecialchars($a['first_name']) ?>
                            </strong>


                            in


                            <!-- Display the group name -->
                            <strong>
                                <?= htmlspecialchars($a['group_name']) ?>
                            </strong>


                            <p>

                                <!--
                                    I remove HTML tags from the message
                                    and shorten it to 60 characters
                                    before displaying it.
                                -->
                                <?= htmlspecialchars(
                                    mb_strimwidth(
                                        strip_tags($a['message']),
                                        0,
                                        60,
                                        '...'
                                    )
                                ) ?>

                            </p>


                        </div>

                    </a>


                <?php endforeach; ?>


            </div>


        <?php else: ?>


            <!-- Message shown when there is no activity. -->
            <p class="empty-state">
                No recent activity yet.
            </p>


        <?php endif; ?>


    </section>

</div>



<!-- ============================================================
     QUICK ACTIONS
     ============================================================ -->

<section class="quick-actions">


    <!-- Create group option -->
    <div class="action-card">

        <h3>Create a Study Group</h3>

        <p>
            Start a new group and invite others to collaborate.
        </p>

        <a href="create_group.php" class="btn-secondary">
            Create Group
        </a>

    </div>


    <!-- Join group option -->
    <div class="action-card">

        <h3>Join a Study Group</h3>

        <p>
            Browse groups or get personalized recommendations.
        </p>

        <a href="join_groups.php" class="btn-secondary">
            Join Group
        </a>

    </div>


</section>


</main>




<footer>

    <!--
        date('Y') automatically displays the current year.
        For example, in 2026 it displays 2026.
    -->
    &copy; <?= date('Y') ?> StudyBuddy. All rights reserved.

</footer>


</body>
</html>

