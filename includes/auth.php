<?php
/**
 * Authentication Functions
 * Handles login, registration, password management, and session auth.
 */

if (!defined('BASE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get currently authenticated user data
 */
function getCurrentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    // Cache in session to avoid repeated DB queries
    if (isset($_SESSION['user_cache']) && $_SESSION['user_cache']['id'] == $_SESSION['user_id']) {
        return $_SESSION['user_cache'];
    }

    $pdo = getDBConnection();
    $stmt = $pdo->prepare(
        "SELECT u.*, r.role_name
         FROM users u
         JOIN roles r ON u.role_id = r.id
         WHERE u.id = :id AND u.is_active = 1"
    );
    $stmt->execute(['id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if ($user) {
        unset($user['password_hash']); // Never cache password
        $_SESSION['user_cache'] = $user;
    }

    return $user ?: null;
}

/**
 * Require authentication — redirect to login if not authenticated
 */
function requireAuth(): array
{
    if (!isLoggedIn()) {
        setFlash('error', 'Please log in to access this page.');
        redirect(BASE_URL . '/modules/auth/login.php');
    }

    $user = getCurrentUser();
    if (!$user) {
        // User record deleted or deactivated
        session_destroy();
        redirect(BASE_URL . '/modules/auth/login.php');
    }

    return $user;
}

/**
 * Authenticate user with username/email and password
 *
 * @return array|false User data or false on failure
 */
function authenticateUser(PDO $pdo, string $identifier, string $password)
{
    $stmt = $pdo->prepare(
        "SELECT u.*, r.role_name
         FROM users u
         JOIN roles r ON u.role_id = r.id
         WHERE (u.username = :ident1 OR u.email = :ident2)
           AND u.is_active = 1
           AND u.credentials_set = 1
           AND u.email_verified = 1"
    );
    $stmt->execute(['ident1' => $identifier, 'ident2' => $identifier]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        // Check if rehash needed
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT)) {
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            $update = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
            $update->execute(['hash' => $newHash, 'id' => $user['id']]);
        }
        return $user;
    }

    return false;
}

/**
 * Create user session after successful login
 */
function createUserSession(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['role_id']    = $user['role_id'];
    $_SESSION['role_name']  = $user['role_name'];
    $_SESSION['username']   = $user['username'];
    $_SESSION['user_cache'] = null; // Force fresh load
    $_SESSION['last_activity'] = time();
    $_SESSION['created'] = time();
}

/**
 * Destroy session and log out
 */
function logout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/**
 * Register a new user (step 1: basic info)
 *
 * @return array ['success' => bool, 'user_id' => int|null, 'error' => string]
 */
function registerUser(PDO $pdo, array $data): array
{
    $result = ['success' => false, 'user_id' => null, 'error' => ''];

    // Check duplicate email
    $stmt = $pdo->prepare("SELECT id, email_verified, credentials_set FROM users WHERE email = :email");
    $stmt->execute(['email' => $data['email']]);
    $existing = $stmt->fetch();

    if ($existing) {
        // If registration is fully complete, block duplicate
        if ($existing['email_verified'] && $existing['credentials_set']) {
            $result['error'] = 'This email is already registered.';
            return $result;
        }

        // Allow re-registration for incomplete accounts (OTP expired, etc.)
        try {
            $stmt = $pdo->prepare(
                "UPDATE users SET name = :name, department = :dept, session_year = :session,
                        room_number = :room, blood_group = :blood, contact_no = :contact
                 WHERE id = :id"
            );
            $stmt->execute([
                'name'    => $data['name'],
                'dept'    => $data['department'],
                'session' => $data['session'],
                'room'    => $data['room_number'],
                'blood'   => $data['blood_group'],
                'contact' => $data['contact_no'],
                'id'      => $existing['id'],
            ]);
            $result['success'] = true;
            $result['user_id'] = (int) $existing['id'];
        } catch (PDOException $e) {
            error_log('Re-registration error: ' . $e->getMessage());
            $result['error'] = 'Registration failed. Please try again.';
        }

        return $result;
    }

    // Insert new user
    $stmt = $pdo->prepare(
        "INSERT INTO users (name, department, session_year, room_number, blood_group, contact_no, email)
         VALUES (:name, :dept, :session, :room, :blood, :contact, :email)"
    );

    try {
        $stmt->execute([
            'name'    => $data['name'],
            'dept'    => $data['department'],
            'session' => $data['session'],
            'room'    => $data['room_number'],
            'blood'   => $data['blood_group'],
            'contact' => $data['contact_no'],
            'email'   => $data['email'],
        ]);
        $result['success'] = true;
        $result['user_id'] = (int) $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log('Registration error: ' . $e->getMessage());
        $result['error'] = 'Registration failed. Please try again.';
    }

    return $result;
}

/**
 * Set user credentials (username + password) after OTP verification
 */
function setUserCredentials(PDO $pdo, int $userId, string $username, string $password): array
{
    $result = ['success' => false, 'error' => ''];

    // Check username uniqueness
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = :uname AND id != :id");
    $stmt->execute(['uname' => $username, 'id' => $userId]);
    if ($stmt->fetch()) {
        $result['error'] = 'Username is already taken.';
        return $result;
    }

    // Validate password strength
    if (strlen($password) < 8) {
        $result['error'] = 'Password must be at least 8 characters.';
        return $result;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare(
        "UPDATE users SET username = :uname, password_hash = :hash,
                email_verified = 1, credentials_set = 1
         WHERE id = :id"
    );

    try {
        $stmt->execute(['uname' => $username, 'hash' => $hash, 'id' => $userId]);
        $result['success'] = true;
    } catch (PDOException $e) {
        error_log('Set credentials error: ' . $e->getMessage());
        $result['error'] = 'Failed to set credentials. Please try again.';
    }

    return $result;
}

/**
 * Reset password after OTP verification
 */
function resetPassword(PDO $pdo, string $email, string $newPassword): array
{
    $result = ['success' => false, 'error' => ''];

    if (strlen($newPassword) < 8) {
        $result['error'] = 'Password must be at least 8 characters.';
        return $result;
    }

    $hash = password_hash($newPassword, PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE email = :email AND is_active = 1");
    $stmt->execute(['hash' => $hash, 'email' => $email]);

    if ($stmt->rowCount() > 0) {
        $result['success'] = true;
    } else {
        $result['error'] = 'User not found or inactive.';
    }

    return $result;
}

