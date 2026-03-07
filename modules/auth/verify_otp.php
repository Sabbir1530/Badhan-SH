<?php

require_once __DIR__ . '/../../config/app.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/modules/dashboard/index.php');
}


$purpose = $_SESSION['otp_purpose'] ?? 'registration';
$email = '';

if ($purpose === 'registration') {
    if (empty($_SESSION['reg_email'])) {
        setFlash('error', 'Please register first.');
        redirect(BASE_URL . '/modules/auth/register.php');
    }
    $email = $_SESSION['reg_email'];
} elseif ($purpose === 'forgot_password') {
    if (empty($_SESSION['reset_email'])) {
        setFlash('error', 'Please request a password reset first.');
        redirect(BASE_URL . '/modules/auth/forgot_password.php');
    }
    $email = $_SESSION['reset_email'];
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    $otp = sanitize($_POST['otp'] ?? '');

    if (empty($otp) || strlen($otp) !== OTP_LENGTH) {
        $errors[] = 'Please enter a valid ' . OTP_LENGTH . '-digit OTP.';
    }

    if (empty($errors)) {
        $pdo = getDBConnection();

        if (verifyOTP($pdo, $email, $otp, $purpose)) {
            if ($purpose === 'registration') {
                $_SESSION['otp_verified'] = true;
                setFlash('success', 'Email verified! Please set your username and password.');
                redirect(BASE_URL . '/modules/auth/set_credentials.php');
            } else {
                $_SESSION['reset_verified'] = true;
                setFlash('success', 'OTP verified! Please set your new password.');
                redirect(BASE_URL . '/modules/auth/reset_password.php');
            }
        } else {
            $errors[] = 'Invalid or expired OTP. Please try again.';
        }
    }
}

$pageTitle = 'Verify OTP';
include BASE_PATH . '/includes/header.php';
?>

<div class="auth-card">
    <div class="auth-header">
        <span class="auth-logo">🔐</span>
        <h1>Verify Your Email</h1>
        <p>We sent a <?= OTP_LENGTH ?>-digit code to<br><strong><?= sanitize($email) ?></strong></p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= sanitize($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="" class="auth-form">
        <?= csrfField() ?>

        <div class="form-group">
            <label for="otp">Enter OTP</label>
            <input type="text" id="otp" name="otp" maxlength="<?= OTP_LENGTH ?>"
                   placeholder="Enter <?= OTP_LENGTH ?>-digit code"
                   class="otp-input" autocomplete="off" autofocus required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Verify OTP</button>
    </form>

    <div class="auth-footer">
        <p>Didn't receive the code?
            <a href="<?= BASE_URL ?>/modules/auth/resend_otp.php">Resend OTP</a>
        </p>
        <p><a href="<?= BASE_URL ?>/modules/auth/register.php">← Back to Registration</a></p>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
