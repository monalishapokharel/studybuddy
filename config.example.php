<?php
// Copy this file to config.php and fill in your own values.
// config.php is listed in .gitignore so your secrets never reach GitHub.
return [
    // Google Cloud Console -> APIs & Services -> Credentials -> OAuth client
    'google_client_id'     => 'YOUR_CLIENT_ID.apps.googleusercontent.com',
    'google_client_secret' => 'YOUR_CLIENT_SECRET',
    'google_redirect_uri'  => 'http://localhost/login/google-callback.php',

    // Gmail account + 16-character App Password used to send emails
    'gmail_address'        => 'your_email@gmail.com',
    'gmail_app_password'   => 'your_16_char_app_password',
];
