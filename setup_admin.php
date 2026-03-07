<?php


define('BASE_PATH', __DIR__);
require_once BASE_PATH . '/config/constants.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';

$pdo = getDBConnection();
$errors = [];
$success = false;


$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role_id = :role AND is_active = 1 AND credentials_set = 1");
$stmt->execute(['role' => ROLE_PRESIDENT]);
$presidentExists = (int) $stmt->fetchColumn() > 0;

if ($presidentExists) {
    $errors[] = 'A President account already exists. This setup page is no longer needed. Please delete this file.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$presidentExists) {
    $name       = trim($_POST['name'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $session    = trim($_POST['session'] ?? '');
    $room       = trim($_POST['room_number'] ?? '');
    $bloodGroup = trim($_POST['blood_group'] ?? '');
    $contact    = trim($_POST['contact_no'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm_password'] ?? '';

    
    if (empty($name) || strlen($name) < 2) $errors[] = 'Name is required.';
    if (empty($department)) $errors[] = 'Department is required.';
    if (empty($session)) $errors[] = 'Session is required.';
    if (empty($room)) $errors[] = 'Room number is required.';
    if (!in_array($bloodGroup, BLOOD_GROUPS, true)) $errors[] = 'Invalid blood group.';
    if (empty($contact)) $errors[] = 'Contact is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if (empty($username) || strlen($username) < 3) $errors[] = 'Username must be at least 3 characters.';
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) $errors[] = 'Username can only contain letters, numbers, and underscores.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email OR username = :uname");
        $stmt->execute(['email' => $email, 'uname' => $username]);
        if ($stmt->fetch()) {
            $errors[] = 'Email or username already exists.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare(
            "INSERT INTO users (name, department, session_year, room_number, blood_group, contact_no,
                                email, username, password_hash, role_id, email_verified, credentials_set, is_active)
             VALUES (:name, :dept, :session, :room, :blood, :contact,
                     :email, :username, :hash, :role, 1, 1, 1)"
        );
        try {
            $stmt->execute([
                'name'     => $name,
                'dept'     => $department,
                'session'  => $session,
                'room'     => $room,
                'blood'    => $bloodGroup,
                'contact'  => $contact,
                'email'    => $email,
                'username' => $username,
                'hash'     => $hash,
                'role'     => ROLE_PRESIDENT,
            ]);
            $success = true;
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initial Setup — <?= APP_NAME ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 40px 20px; }
        .setup-card { max-width: 550px; margin: 0 auto; background: #fff; border-radius: 10px; padding: 35px; box-shadow: 0 2px 15px rgba(0,0,0,0.1); }
        h1 { color: #c0392b; text-align: center; margin-bottom: 5px; font-size: 22px; }
        .subtitle { text-align: center; color: #888; margin-bottom: 25px; font-size: 14px; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; }
        .alert-danger { background: #fde8e8; color: #c0392b; border: 1px solid #f5c6cb; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .form-group { margin-bottom: 16px; }
        .form-row { display: flex; gap: 12px; }
        .form-row .form-group { flex: 1; }
        label { display: block; font-weight: bold; margin-bottom: 4px; font-size: 13px; color: #333; }
        input, select { width: 100%; padding: 10px 12px; border: 1px solid #ddd; border-radius: 6px; font-size: 14px; }
        input:focus, select:focus { outline: none; border-color: #c0392b; }
        .btn { display: block; width: 100%; padding: 12px; background: #c0392b; color: #fff; border: none; border-radius: 6px; font-size: 16px; cursor: pointer; margin-top: 10px; }
        .btn:hover { background: #a93226; }
        .warning { background: #fff3cd; border: 1px solid #ffc107; padding: 12px; border-radius: 6px; margin-bottom: 20px; font-size: 13px; color: #856404; }
        a { color: #c0392b; }
    </style>
</head>
<body>
<div class="setup-card">
    <h1>🩸 <?= htmlspecialchars(APP_NAME) ?></h1>
    <p class="subtitle">Initial Setup — Create President Account</p>

    <div class="warning">
        ⚠️ <strong>One-time setup:</strong> This creates the initial President account.
        After setup, the President can assign roles (GS, Treasurer, IES) to other registered members
        via <strong>User Management</strong>. Delete this file after use.
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            ✅ <strong>President account created!</strong><br>
            You can now <a href="<?= BASE_URL ?>/modules/auth/login.php">log in</a> and manage users.<br>
            <strong>Please delete this file (setup_admin.php) now.</strong>
        </div>
    <?php else: ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul style="margin: 0; padding-left: 20px;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!$presidentExists): ?>
        <form method="POST">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Department</label>
                    <input type="text" name="department" value="<?= htmlspecialchars($_POST['department'] ?? '') ?>" placeholder="e.g., CSE" required>
                </div>
                <div class="form-group">
                    <label>Session</label>
                    <input type="text" name="session" value="<?= htmlspecialchars($_POST['session'] ?? '') ?>" placeholder="e.g., 2022-23" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Room Number</label>
                    <input type="text" name="room_number" value="<?= htmlspecialchars($_POST['room_number'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Blood Group</label>
                    <select name="blood_group" required>
                        <option value="">Select</option>
                        <?php foreach (BLOOD_GROUPS as $bg): ?>
                            <option value="<?= $bg ?>" <?= ($_POST['blood_group'] ?? '') === $bg ? 'selected' : '' ?>><?= $bg ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Contact Number</label>
                <input type="tel" name="contact_no" value="<?= htmlspecialchars($_POST['contact_no'] ?? '') ?>" placeholder="01XXXXXXXXX" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <hr style="margin: 20px 0; border: none; border-top: 1px solid #eee;">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" placeholder="Letters, numbers, underscores" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Min 8 characters" required>
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" placeholder="Repeat password" required>
                </div>
            </div>
            <button type="submit" class="btn">Create President Account</button>
        </form>
        <?php endif; ?>

    <?php endif; ?>
</div>
</body>
</html>
