<?php

require_once __DIR__ . '/../../config/app.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/modules/dashboard/index.php');
}

$purpose = $_SESSION['otp_purpose'] ?? 'registration';
$email = '';
$userId = null;

if ($purpose === 'registration') {
    $email  = $_SESSION['reg_email'] ?? '';
    $userId = $_SESSION['reg_user_id'] ?? null;
} else {
    $email = $_SESSION['reset_email'] ?? '';
}

if (empty($email)) {
    setFlash('error', 'Session expired. Please start over.');
    redirect(BASE_URL . '/modules/auth/register.php');
}


$resendKey = 'otp_last_resend';
if (isset($_SESSION[$resendKey]) && (time() - $_SESSION[$resendKey]) < 60) {
    setFlash('warning', 'Please wait 60 seconds before requesting a new code.');
    redirect(BASE_URL . '/modules/auth/verify_otp.php');
}

$pdo = getDBConnection();
$otp = generateOTP(OTP_LENGTH);
storeOTP($pdo, $email, $otp, $purpose, $userId);
sendOTPEmail($email, $otp, $purpose);

$_SESSION[$resendKey] = time();

setFlash('success', 'A new verification code has been sent to your email.');
redirect(BASE_URL . '/modules/auth/verify_otp.php');
