```php
<?php

// Start the session so we know which user is creating the group.
session_start();


// Check if the user is logged in.
if (!isset($_SESSION['user_id'])) {

    // Send the user to the register page if they are not logged in.
    header("Location: register.php");
    exit();
}


// Connect PHP to the login database.
$con = new mysqli("127.0.0.1:3306", "root", "", "login");


// Check if the database connection failed.
if ($con->connect_error) {
    die("Connection failed: " . $con->connect_error);
}


// Store validation errors here.
$errors = [];

// These variables keep the old input if there is an error.
$old_group_name = '';
$old_description = '';


// Check if the form was submitted using POST.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_group'])) {

    // Get the group name from the form and remove extra spaces.
    $group_name = trim($_POST['group_name'] ?? '');

    // Get the group description from the form.
    $description = trim($_POST['description'] ?? '');

    // Get the logged-in user's ID from the session.
    $user_id = $_SESSION['user_id'];


    // Save the entered values so they can be shown again if validation fails.
    $old_group_name = $group_name;
    $old_description = $description;


    // Check that the group name is not empty.
    if ($group_name === '') {

        $errors[] = "Group name is required.";

    // Check that the group name is not longer than 80 characters.
    } elseif (mb_strlen($group_name) > 80) {

        $errors[] = "Group name must be 80 characters or fewer.";
    }


    // Check that the description is not longer than 300 characters.
    if (mb_strlen($description) > 300) {
        $errors[] = "Description must be 300 characters or fewer.";
    }


    // Only create the group if there are no errors.
    if (empty($errors)) {

        // Insert the new group into the groups table.
        $stmt = $con->prepare(
            "INSERT INTO groups (group_name, description, created_by)
             VALUES (?, ?, ?)"
        );


        // Send the group name, description and user ID to the query.
        $stmt->bind_param("ssi", $group_name, $description, $user_id);


        // Run the insert query.
        if ($stmt->execute()) {

            // Get the ID of the newly created group.
            $group_id = $stmt->insert_id;


            // Add the creator to the group_members table.
            // The creator is automatically given the admin role.
            $stmt2 = $con->prepare(
                "INSERT INTO group_members (group_id, user_id, role)
                 VALUES (?, ?, 'admin')"
            );


            // Send the group ID and user ID to the query.
            $stmt2->bind_param("ii", $group_id, $user_id);


            // Add the user as the first member of the group.
            $stmt2->execute();


            // Close the second database statement.
            $stmt2->close();

            // Close the first database statement.
            $stmt->close();

            // Close the database connection.
            $con->close();


            // Send the user to My Groups after successfully creating the group.
            header("Location: my_groups.php");
            exit();

        } else {

            // Show an error if the group could not be created.
            $errors[] = "Error creating group. Please try again.";
        }


        // Close the database statement.
        $stmt->close();
    }
}


// Close the database connection.
$con->close();

?>
<!DOCTYPE html>
<html>

<head>

    <!-- Page title shown in the browser tab. -->
    <title>Create Group - StudyBuddy</title>

    <!-- Import Poppins font. -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
          rel="stylesheet">

    <!-- Connect this page to its CSS file. -->
    <link rel="stylesheet" href="create_group.css?v=1">

</head>

<body>


<!-- Header and navigation -->
<header>

    <div class="logo">STUDYBUDDY</div>

    <!-- Navigation links -->
    <nav>

        <a href="dashboard.php">Dashboard</a>
        <a href="my_groups.php">My Groups</a>

        <!-- This page is marked as active. -->
        <a class="active" href="join_groups.php">Join Groups</a>

        <a href="profile.php">Profile</a>
        <a href="logout.php">Logout</a>

    </nav>

</header>


<main class="page page-narrow">


    <!-- Page heading -->
    <div class="page-header">

        <div>

            <h2>Create a New Group</h2>

            <p class="page-subtitle">
                Start a space for people to study together
            </p>

        </div>


        <!-- Back button -->
        <a href="dashboard.php" class="btn-secondary">
            ← Back to Dashboard
        </a>

    </div>


    <!-- Show validation errors if there are any. -->
    <?php if (!empty($errors)): ?>

        <div class="error-message">

            <ul>

                <!-- Display each error message. -->
                <?php foreach ($errors as $error): ?>

                    <li>
                        <?= htmlspecialchars($error) ?>
                    </li>

                <?php endforeach; ?>

            </ul>

        </div>

    <?php endif; ?>


    <!-- Main create-group form card -->
    <div class="form-card">

        <div class="form-card-accent"></div>


        <!-- Form sends the data to this same page using POST. -->
        <form method="POST" action="" id="createGroupForm">


            <!-- Group name input -->
            <div class="input-group">

                <input
                    type="text"
                    name="group_name"
                    id="group_name"
                    placeholder=" "
                    maxlength="80"
                    value="<?= htmlspecialchars($old_group_name) ?>"
                    required
                >

                <label for="group_name">
                    Group Name
                </label>

                <span class="field-hint">
                    e.g. "Calculus II Study Circle"
                </span>

            </div>


            <!-- Group description input -->
            <div class="input-group">

                <textarea
                    name="description"
                    id="description"
                    placeholder=" "
                    maxlength="300"
                    rows="4"
                ><?= htmlspecialchars($old_description) ?></textarea>

                <label for="description">
                    Description (optional)
                </label>


                <!-- Shows the current number of typed characters. -->
                <span class="char-counter">
                    <span id="charCount">0</span>/300
                </span>

            </div>


            <!-- Information shown below the form fields -->
            <div class="form-meta">

                <div class="meta-icon">i</div>

                <p>
                    You'll automatically become the owner and first member
                    of this group once it's created.
                </p>

            </div>


            <!-- Button used to submit the form -->
            <button
                type="submit"
                name="create_group"
                class="btn-primary btn-block"
            >
                Create Group
            </button>

        </form>

    </div>

</main>


<script>

    // Get the description textarea from the page.
    const descField = document.getElementById('description');

    // Get the element that displays the character count.
    const charCount = document.getElementById('charCount');


    // Update the character counter.
    function updateCount() {

        // Show how many characters have been typed.
        charCount.textContent = descField.value.length;
    }


    // Run the function whenever the user types.
    descField.addEventListener('input', updateCount);


    // Run it once when the page first loads.
    updateCount();

</script>

</body>
</html>
```
