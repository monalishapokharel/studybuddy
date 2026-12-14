<?php
/**
 * mail-config.php
 *
 * Central place to send email via Gmail SMTP using PHPMailer.
 * Fill in GMAIL_ADDRESS and GMAIL_APP_PASSWORD below.
 *
 * How to get a Gmail App Password:
 * 1. Go to your Google Account -> Security
 * 2. Turn on 2-Step Verification (required for App Passwords to appear)
 * 3. Go to Security -> App Passwords
 * 4. Create one for "Mail" / "Other (Custom name)" -> StudyBuddy
 * 5. Google gives you a 16-character password like "abcd efgh ijkl mnop"
 *    Paste it below with or without spaces.
 */

require __DIR__ . '/src/Exception.php';
require __DIR__ . '/src/PHPMailer.php';
require __DIR__ . '/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

// ===== FILL THESE IN =====
$mailConfig = require __DIR__ . '/config.php';
define('GMAIL_ADDRESS', $mailConfig['gmail_address']);
define('GMAIL_APP_PASSWORD', $mailConfig['gmail_app_password']);
define('MAIL_FROM_NAME', 'StudyBuddy');
// ==========================

/**
 * Sends an email via Gmail SMTP.
 *
 * @param string $toEmail
 * @param string $toName
 * @param string $subject
 * @param string $htmlBody
 * @return true|string  true on success, or the error message string on failure
 */
function send_mail(string $toEmail, string $toName, string $subject, string $htmlBody)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = GMAIL_ADDRESS;
        $mail->Password   = GMAIL_APP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom(GMAIL_ADDRESS, MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody  = strip_tags($htmlBody);

        $mail->send();
        return true;

    } catch (Exception $e) {
        $error = $mail->ErrorInfo ?: $e->getMessage();
        error_log('Mail send failed: ' . $error);
        return $error;
    }
}