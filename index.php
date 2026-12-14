<?php
// Home page: send signed-in users to their dashboard, everyone else to sign in.
session_start();
header('Location: ' . (isset($_SESSION['user_id']) ? 'dashboard.php' : 'login.php'));
exit;
