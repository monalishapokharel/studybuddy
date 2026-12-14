
<?php

// I load the Composer libraries that my project needs.
// This allows PHP to use the Google API/Google Client classes.
require __DIR__ . '/vendor/autoload.php';

// Keys live in config.php, which is NOT committed to Git.
// Copy config.example.php to config.php and fill in your own values.
$config = require __DIR__ . '/config.php';

// I create a Google Client object.
// This object is used to communicate with Google's authentication system.
$client = new Google_Client();


// Here I provide the Client ID that I got from Google Cloud Console.
// Google uses this ID to identify my application.
$client->setClientId($config['google_client_id']);


// Here I provide the Client Secret from Google Cloud Console.
// This is used together with the Client ID to identify my application.
// IMPORTANT: I keep this secret private and do not expose it publicly.
$client->setClientSecret($config['google_client_secret']);


// This tells Google where to send the user after they successfully
// complete the Google login.
// In my project, the user is sent back to google-callback.php.
$client->setRedirectUri($config['google_redirect_uri']);


// I request the user's email permission from Google.
// This allows my application to receive the user's email address.
$client->addScope("email");


// I also request the user's basic profile information,
// such as their name and profile details.
$client->addScope("profile");

?>

