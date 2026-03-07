<?php

require_once __DIR__ . '/../../config/app.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/modules/dashboard/index.php');
}


if (empty($_SESSION['otp_verified']) || empty($_SESSION['reg_user_id'])) {
    setFlash('error', 'Please complete email verification first.');
    redirect(BASE_URL . '/modules/auth/register.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    
    if (empty($username) || strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Username can only contain letters, numbers, and underscores.';
    }

    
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
        $result = setUserCredentials($pdo, (int) $_SESSION['reg_user_id'], $username, $password);

        if ($result['success']) {
            
            unset($_SESSION['reg_email'], $_SESSION['reg_user_id'], $_SESSION['otp_verified'], $_SESSION['otp_purpose']);

            setFlash('success', 'Account created successfully! Please log in.');
            redirect(BASE_URL . '/modules/auth/login.php');
        } else {
            $errors[] = $result['error'];
        }
    }
}

$pageTitle = 'Set Credentials';
include BASE_PATH . '/includes/header.php';
?>

<div class="auth-card">
    <div class="auth-header">
        <span class="auth-logo">👤</span>
        <h1>Set Your Credentials</h1>
        <p>Choose a username and a strong password</p>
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
            <label for="username">Username <span class="required">*</span></label>
            <input type="text" id="username" name="username" value="<?= sanitize($_POST['username'] ?? '') ?>"
                   placeholder="Choose a username" autocomplete="username" required>
            <small class="form-hint">Letters, numbers, and underscores only</small>
        </div>

        <div class="form-group">
            <label for="password">Password <span class="required">*</span></label>
            <input type="password" id="password" name="password"
                   placeholder="Min 8 characters" autocomplete="new-password" required>
            <small class="form-hint">At least 8 characters, 1 uppercase, 1 number</small>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password <span class="required">*</span></label>
            <input type="password" id="confirm_password" name="confirm_password"
                   placeholder="Re-enter password" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
