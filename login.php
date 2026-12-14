
<?php

// I start the session here because I need to keep information about the
// current user while they move between different pages.
session_start();

// This file contains the Google login configuration and creates the
// Google client that my application uses to connect with Google.
require 'google-config.php';

// Here I create the Google authentication URL.
// When the user clicks "Continue with Google", they will be sent to this URL
// to log in with their Google account.
$googleURL = $client->createAuthUrl();

// I check if another PHP file, such as google-callback.php, has sent
// an error or notification message through the session.
$flash = $_SESSION['flash'] ?? null;

// After reading the message, I remove it from the session so that
// it does not appear again when the page is refreshed.
unset($_SESSION['flash']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- This sets the character encoding used by the page. -->
    <meta charset="UTF-8">

    <!-- This makes the website responsive on phones, tablets and computers. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- This is the title shown in the browser tab. -->
    <title>Sign In - StudyBuddy</title>

    <!-- I use Font Awesome so I can display icons such as the Google,
         user group, comments and video icons. -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- I use the Poppins font to improve the appearance of the website. -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
          rel="stylesheet">

    <!-- This is my own CSS file where I designed the login page. -->
    <link rel="stylesheet" href="login.css?v=6">
</head>

<body>

<!-- This is the main container for the whole login page. -->
<div class="auth-page">

    <!-- LEFT SIDE: This section introduces StudyBuddy to the user. -->
    <div class="brand-panel">

        <div class="brand-content">

            <!-- Website name/logo -->
            <div class="auth-logo">STUDYBUDDY</div>

            <!-- Main heading describing the purpose of StudyBuddy. -->
            <h1 class="brand-heading">
                Studying alone is boring.<br>
                Let's fix that.
            </h1>

            <!-- Short explanation of what StudyBuddy does. -->
            <p class="brand-subheading">
                StudyBuddy connects you with people who are learning the same
                things you are — so you can stay motivated, explain ideas to
                each other, and actually enjoy the process.
            </p>

            <!-- This contains the main features of the system. -->
            <div class="brand-blog">

                <!-- Feature 1 -->
                <div class="blog-card">

                    <!-- Icon for matching users -->
                    <div class="blog-icon">
                        <i class="fas fa-user-group"></i>
                    </div>

                    <div class="blog-text">

                        <h3>Match by interest</h3>

                        <p>
                            Get matched with people studying the same subjects
                            and topics as you — no more grinding solo.
                        </p>

                    </div>
                </div>


                <!-- Feature 2 -->
                <div class="blog-card">

                    <!-- Icon for communication -->
                    <div class="blog-icon">
                        <i class="fas fa-comments"></i>
                    </div>

                    <div class="blog-text">

                        <h3>Teach and learn together</h3>

                        <p>
                            Explaining a concept to someone else is one of the
                            best ways to actually understand it.
                        </p>

                    </div>
                </div>


                <!-- Feature 3 -->
                <div class="blog-card">

                    <!-- Icon for video communication -->
                    <div class="blog-icon">
                        <i class="fas fa-video"></i>
                    </div>

                    <div class="blog-text">

                        <h3>Chat, call, and share files</h3>

                        <p>
                            Everything you need to study together lives in one
                            group — no more juggling five different apps.
                        </p>

                    </div>
                </div>

            </div>
        </div>
    </div>


    <!-- RIGHT SIDE: This is the actual login/authentication section. -->
    <div class="form-panel">

        <div class="form-panel-inner">

            <!-- I only display this message if an error or notification
                 was sent through the session. -->
            <?php if ($flash): ?>

                <!-- htmlspecialchars() protects the page from unsafe HTML
                     being inserted into the message. -->
                <div class="flash-message flash-<?= htmlspecialchars($flash['type']) ?>">

                    <!-- This displays the actual message text. -->
                    <?= htmlspecialchars($flash['text']) ?>

                </div>

            <?php endif; ?>


            <!-- Main sign-in container -->
            <div class="container" id="signIn">

                <!-- Login page heading -->
                <h1 class="form-title">
                    Welcome to StudyBuddy
                </h1>

                <!-- Small description under the heading -->
                <p class="form-subtitle">
                    Find your study partners in seconds
                </p>


                <!--
                    This link contains the Google authentication URL
                    generated earlier in PHP.

                    When the user clicks the button, they are redirected
                    to Google's login page.
                -->
                <a href="<?php echo $googleURL; ?>" class="google-link">

                    <!-- The button itself is only used for the visual login
                         button. The actual redirection is handled by the
                         <a> tag above. -->
                    <button type="button" class="google-btn">

                        <!-- Google icon -->
                        <i class="fab fa-google"></i>

                        <!-- Text shown on the button -->
                        <span>Continue with Google</span>

                    </button>
                </a>


                <!-- Small explanation about why Google login is being used. -->
                <p class="signin-note">
                    We use Google Sign-In to keep your account secure — no separate
                    password to remember or lose.
                </p>

            </div>
        </div>
    </div>

</div>

</body>
</html>
