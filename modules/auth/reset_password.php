<?php

require_once __DIR__ . '/../../config/app.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/modules/dashboard/index.php');
}

if (empty($_SESSION['reset_verified']) || empty($_SESSION['reset_email'])) {
    setFlash('error', 'Please verify your OTP first.');
    redirect(BASE_URL . '/modules/auth/forgot_password.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $pdo = getDBConnection();
        $result = resetPassword($pdo, $_SESSION['reset_email'], $password);

        if ($result['success']) {
            unset($_SESSION['reset_email'], $_SESSION['reset_verified'], $_SESSION['otp_purpose']);
            setFlash('success', 'Password reset successfully! Please log in.');
            redirect(BASE_URL . '/modules/auth/login.php');
        } else {
            $errors[] = $result['error'];
        }
    }
}

$pageTitle = 'Reset Password';
include BASE_PATH . '/includes/header.php';
?>

<div class="auth-card">
    <div class="auth-header">
        <span class="auth-logo">🔒</span>
        <h1>Reset Password</h1>
        <p>Enter your new password</p>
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
            <label for="password">New Password <span class="required">*</span></label>
            <input type="password" id="password" name="password"
                   placeholder="Min 8 characters" autocomplete="new-password" required>
            <small class="form-hint">At least 8 characters, 1 uppercase, 1 number</small>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm New Password <span class="required">*</span></label>
            <input type="password" id="confirm_password" name="confirm_password"
                   placeholder="Re-enter password" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
    </form>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
