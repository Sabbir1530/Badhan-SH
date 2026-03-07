<?php

require_once __DIR__ . '/../../config/app.php';


if (isLoggedIn()) {
    redirect(BASE_URL . '/modules/dashboard/index.php');
}

$errors = [];
$old = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    
    $old = [
        'name'        => sanitize($_POST['name'] ?? ''),
        'department'  => sanitize($_POST['department'] ?? ''),
        'session'     => sanitize($_POST['session'] ?? ''),
        'room_number' => sanitize($_POST['room_number'] ?? ''),
        'blood_group' => sanitize($_POST['blood_group'] ?? ''),
        'contact_no'  => sanitize($_POST['contact_no'] ?? ''),
        'email'       => sanitize($_POST['email'] ?? ''),
    ];

    
    if (empty($old['name']) || strlen($old['name']) < 2) {
        $errors[] = 'Name is required (min 2 characters).';
    }
    if (empty($old['department'])) {
        $errors[] = 'Department is required.';
    }
    if (empty($old['session'])) {
        $errors[] = 'Session is required.';
    }
    if (empty($old['room_number'])) {
        $errors[] = 'Room number is required.';
    }
    if (!isValidBloodGroup($old['blood_group'])) {
        $errors[] = 'Please select a valid blood group.';
    }
    if (!isValidPhone($old['contact_no'])) {
        $errors[] = 'Please enter a valid contact number.';
    }
    if (!isInstitutionalEmail($old['email'])) {
        $errors[] = 'Please enter a valid institutional email address.';
    }

    if (empty($errors)) {
        $pdo = getDBConnection();

        $regResult = registerUser($pdo, [
            'name'        => $old['name'],
            'department'  => $old['department'],
            'session'     => $old['session'],
            'room_number' => $old['room_number'],
            'blood_group' => $old['blood_group'],
            'contact_no'  => $old['contact_no'],
            'email'       => $old['email'],
        ]);

        if ($regResult['success']) {
            
            $otp = generateOTP(OTP_LENGTH);
            storeOTP($pdo, $old['email'], $otp, 'registration', $regResult['user_id']);
            sendOTPEmail($old['email'], $otp, 'registration');

            
            $_SESSION['reg_email'] = $old['email'];
            $_SESSION['reg_user_id'] = $regResult['user_id'];
            $_SESSION['otp_purpose'] = 'registration';

            setFlash('success', 'Registration submitted! Please check your email for the verification code.');
            redirect(BASE_URL . '/modules/auth/verify_otp.php');
        } else {
            $errors[] = $regResult['error'];
        }
    }
}

$pageTitle = 'Register';
include BASE_PATH . '/includes/header.php';
?>

<div class="auth-card">
    <div class="auth-header">
        <span class="auth-logo">🩸</span>
        <h1><?= APP_NAME ?></h1>
        <p>Create your account</p>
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
            <label for="name">Full Name <span class="required">*</span></label>
            <input type="text" id="name" name="name" value="<?= $old['name'] ?? '' ?>"
                   placeholder="Enter your full name" required>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="department">Department <span class="required">*</span></label>
                <input type="text" id="department" name="department" value="<?= $old['department'] ?? '' ?>"
                       placeholder="e.g., CSE, EEE" required>
            </div>
            <div class="form-group">
                <label for="session">Session <span class="required">*</span></label>
                <input type="text" id="session" name="session" value="<?= $old['session'] ?? '' ?>"
                       placeholder="e.g., 2022-23" required>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="room_number">Room Number <span class="required">*</span></label>
                <input type="text" id="room_number" name="room_number" value="<?= $old['room_number'] ?? '' ?>"
                       placeholder="e.g., 312" required>
            </div>
            <div class="form-group">
                <label for="blood_group">Blood Group <span class="required">*</span></label>
                <select id="blood_group" name="blood_group" required>
                    <option value="">Select Blood Group</option>
                    <?php foreach (BLOOD_GROUPS as $bg): ?>
                        <option value="<?= $bg ?>" <?= (($old['blood_group'] ?? '') === $bg) ? 'selected' : '' ?>>
                            <?= $bg ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="contact_no">Contact Number <span class="required">*</span></label>
            <input type="tel" id="contact_no" name="contact_no" value="<?= $old['contact_no'] ?? '' ?>"
                   placeholder="01XXXXXXXXX" required>
        </div>

        <div class="form-group">
            <label for="email">Institutional Email <span class="required">*</span></label>
            <input type="email" id="email" name="email" value="<?= $old['email'] ?? '' ?>"
                   placeholder="your.email@institution.edu" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Register &amp; Get OTP</button>
    </form>

    <div class="auth-footer">
        <p>Already have an account? <a href="<?= BASE_URL ?>/modules/auth/login.php">Login here</a></p>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
