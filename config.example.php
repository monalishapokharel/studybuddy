<?php
// StudyBuddy settings. Each value can also come from an environment variable
// (used on Google Cloud Run); otherwise the value written here is used.
// Copy this file to config.php and fill in your values.
// config.php is in .gitignore, so it never goes to GitHub.
$env = function (string $name, string $default) {
    $v = getenv($name);
    return ($v === false || $v === '') ? $default : $v;
};

return [
    // ---- Database (XAMPP default: localhost / root / no password) ----
    'db_host'   => $env('DB_HOST', '127.0.0.1'),
    'db_port'   => (int) $env('DB_PORT', '3306'),
    'db_user'   => $env('DB_USER', 'root'),
    'db_pass'   => $env('DB_PASS', ''),
    'db_name'   => $env('DB_NAME', 'login'),
    // On Cloud Run with Cloud SQL, set DB_SOCKET to /cloudsql/PROJECT:REGION:INSTANCE
    'db_socket' => $env('DB_SOCKET', ''),

    // ---- Google sign-in (Google Cloud Console -> Credentials -> OAuth client) ----
    'google_client_id'     => $env('GOOGLE_CLIENT_ID', 'YOUR_CLIENT_ID.apps.googleusercontent.com'),
    'google_client_secret' => $env('GOOGLE_CLIENT_SECRET', 'YOUR_CLIENT_SECRET'),
    // Must match an "Authorized redirect URI" in Google Cloud Console exactly
    'google_redirect_uri'  => $env('GOOGLE_REDIRECT_URI', 'http://localhost/login/google-callback.php'),

    // ---- Gmail for verification / reset emails (App Password) ----
    'gmail_address'      => $env('GMAIL_ADDRESS', 'your_email@gmail.com'),
    'gmail_app_password' => $env('GMAIL_APP_PASSWORD', 'your_16_char_app_password'),
];
