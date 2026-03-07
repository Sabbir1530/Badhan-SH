<?php

require_once __DIR__ . '/../../config/app.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/modules/dashboard/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    $email = sanitize($_POST['email'] ?? '');

    if (!isValidEmail($email)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (empty($errors)) {
        $pdo = getDBConnection();

        
        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = :email AND is_active = 1 AND credentials_set = 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user) {
            $otp = generateOTP(OTP_LENGTH);
            storeOTP($pdo, $email, $otp, 'forgot_password', $user['id']);
            sendOTPEmail($email, $otp, 'forgot_password');

            $_SESSION['reset_email']  = $email;
            $_SESSION['otp_purpose']  = 'forgot_password';

            setFlash('success', 'Verification code sent to your email.');
            redirect(BASE_URL . '/modules/auth/verify_otp.php');
        } else {
            
            setFlash('success', 'If this email is registered, a verification code has been sent.');
            redirect(BASE_URL . '/modules/auth/forgot_password.php');
        }
    }
}

$pageTitle = 'Forgot Password';
include BASE_PATH . '/includes/header.php';
?>

<div class="auth-card">
    <div class="auth-header">
        <span class="auth-logo">🔑</span>
        <h1>Forgot Password</h1>
        <p>Enter your email to receive a verification code</p>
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
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email"
                   value="<?= sanitize($_POST['email'] ?? '') ?>"
                   placeholder="Enter your registered email" autofocus required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Send Verification Code</button>
    </form>

    <div class="auth-footer">
        <p><a href="<?= BASE_URL ?>/modules/auth/login.php">← Back to Login</a></p>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
