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
    <!-- I use the Poppins font to improve the appearance of the website. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- This is my own CSS file where I designed the login page. -->
    <link rel="stylesheet" href="login.css?v=6">
    <link rel="stylesheet" href="theme.css?v=2">
    <link rel="stylesheet" href="mobile.css?v=9">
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
                        <svg class="sb-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.6 6.5-5.6s5.7 2 6.5 5.6"/><circle cx="17" cy="9" r="2.8"/><path d="M16.5 14.5c2.6.2 4.3 2 5 5"/></svg>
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
                        <svg class="sb-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a7.5 7.5 0 0 1-10.9 6.7L4 20l1.8-5.6A7.5 7.5 0 1 1 21 11.5z"/></svg>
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
                        <svg class="sb-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="6" width="13" height="12" rx="2.5"/><path d="M15.5 10.5 21.5 7v10l-6-3.5"/></svg>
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
                        <svg class="sb-ico" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.1 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.1 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>

                        <!-- Text shown on the button -->
                        <span>Continue with Google</span>

                    </button>
                </a>


                <!-- Small explanation about why Google login is being used. -->
                <p class="signin-note">
                    We use Google Sign-In to keep your account secure — no separate
                    password to remember or lose.
                </p>
                <p class="signin-note"><a href="privacy.php" style="color: inherit;">Privacy Policy</a></p>

            </div>
        </div>
    </div>

</div>

</body>
</html>
