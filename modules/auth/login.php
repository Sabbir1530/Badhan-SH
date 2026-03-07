<?php

require_once __DIR__ . '/../../config/app.php';

if (isLoggedIn()) {
    redirect(BASE_URL . '/modules/dashboard/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    $identifier = sanitize($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if (empty($identifier)) {
        $errors[] = 'Username or email is required.';
    }
    if (empty($password)) {
        $errors[] = 'Password is required.';
    }

    if (empty($errors)) {
        $pdo  = getDBConnection();
        $user = authenticateUser($pdo, $identifier, $password);

        if ($user) {
            createUserSession($user);
            setFlash('success', 'Welcome back, ' . $user['name'] . '!');
            redirect(BASE_URL . '/modules/dashboard/index.php');
        } else {
            $errors[] = 'Invalid credentials. Please check your username/email and password.';
        }
    }
}

$pageTitle = 'Login';
include BASE_PATH . '/includes/header.php';
?>

<div class="auth-card">
    <div class="auth-header">
        <span class="auth-logo">🩸</span>
        <h1><?= APP_NAME ?></h1>
        <p>Sign in to your account</p>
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

    <form method="POST" action="" class="auth-form" novalidate>
        <?= csrfField() ?>

        <div class="form-group">
            <label for="identifier">Username or Email</label>
            <input type="text" id="identifier" name="identifier"
                   value="<?= sanitize($_POST['identifier'] ?? '') ?>"
                   placeholder="Enter username or email" autocomplete="username" autofocus required>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   placeholder="Enter your password" autocomplete="current-password" required>
        </div>

        <div class="form-row form-actions-row">
            <label class="checkbox-label">
                <input type="checkbox" name="remember" value="1"> Remember me
            </label>
            <a href="<?= BASE_URL ?>/modules/auth/forgot_password.php" class="link-muted">Forgot Password?</a>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Sign In</button>
    </form>

    <div class="auth-footer">
        <p>Don't have an account? <a href="<?= BASE_URL ?>/modules/auth/register.php">Register here</a></p>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
