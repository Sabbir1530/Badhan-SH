<?php
/**
 * Mailer Module
 * Sends emails (OTP, notifications) via PHPMailer SMTP.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

if (!defined('BASE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

/**
 * Send an email via PHPMailer SMTP
 *
 * @param string $to       Recipient email
 * @param string $subject  Email subject
 * @param string $body     HTML body
 * @return bool
 */
function sendEmail(string $to, string $subject, string $body): bool
{
    $mail = new PHPMailer(true);

    try {
        // SMTP configuration
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        // Sender & recipient
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Failed to send email to {$to}: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Send OTP email
 */
function sendOTPEmail(string $to, string $otp, string $purpose = 'registration'): bool
{
    $purposeText = $purpose === 'registration'
        ? 'complete your registration'
        : 'reset your password';

    $subject = APP_NAME . ' — Your Verification Code';

    $body = '
    <!DOCTYPE html>
    <html>
    <head><meta charset="UTF-8"></head>
    <body style="font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px;">
        <div style="max-width: 500px; margin: 0 auto; background: #fff; border-radius: 8px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <div style="text-align: center; margin-bottom: 20px;">
                <h2 style="color: #c0392b; margin: 0;">' . sanitize(APP_NAME) . '</h2>
                <p style="color: #666; font-size: 14px;">Verification Code</p>
            </div>
            <p>Hello,</p>
            <p>Use the following OTP to ' . $purposeText . ':</p>
            <div style="text-align: center; margin: 25px 0;">
                <span style="display: inline-block; background: #c0392b; color: #fff; font-size: 28px; letter-spacing: 8px; padding: 12px 30px; border-radius: 6px; font-weight: bold;">'
                    . sanitize($otp) .
                '</span>
            </div>
            <p style="color: #888; font-size: 13px;">This code expires in ' . OTP_EXPIRY_MINUTES . ' minutes. Do not share it with anyone.</p>
            <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
            <p style="color: #aaa; font-size: 12px; text-align: center;">If you did not request this, please ignore this email.</p>
        </div>
    </body>
    </html>';

    return sendEmail($to, $subject, $body);
}

