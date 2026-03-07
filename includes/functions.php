<?php
/**
 * Helper / Utility Functions
 * Badhan – Dr. Muhammad Shahidullah Hall Unit Management System
 */

if (!defined('BASE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

/* ================================================================
 * SANITIZATION & VALIDATION
 * ================================================================ */

/**
 * Sanitize user input string
 */
function sanitize(string $input): string
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Validate email format
 */
function isValidEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate institutional email (basic check — customize domain)
 */
function isInstitutionalEmail(string $email): bool
{
    // Accept any valid email; in production, restrict to institutional domain
    // Example: return str_ends_with($email, '@du.ac.bd');
    return isValidEmail($email);
}

/**
 * Validate blood group
 */
function isValidBloodGroup(string $bg): bool
{
    return in_array($bg, BLOOD_GROUPS, true);
}

/**
 * Validate phone number (Bangladeshi format)
 */
function isValidPhone(string $phone): bool
{
    return (bool) preg_match('/^(?:\+?88)?01[3-9]\d{8}$/', preg_replace('/[\s\-]/', '', $phone));
}

/* ================================================================
 * DATE HELPERS
 * ================================================================ */

/**
 * Calculate donation due date (donation_date + 4 months)
 */
function calculateDueDate(string $donationDate): string
{
    $date = new DateTime($donationDate);
    $date->modify('+' . DONATION_INTERVAL_MONTHS . ' months');
    return $date->format('Y-m-d');
}

/**
 * Format date for display
 */
function formatDate(string $date, string $format = 'd M Y'): string
{
    return (new DateTime($date))->format($format);
}

/**
 * Get month-year options for filtering
 */
function getMonthOptions(PDO $pdo, string $table, string $dateColumn): array
{
    $stmt = $pdo->query(
        "SELECT DISTINCT DATE_FORMAT({$dateColumn}, '%Y-%m') AS month_key,
                DATE_FORMAT({$dateColumn}, '%M %Y') AS month_label
         FROM {$table}
         ORDER BY month_key DESC"
    );
    return $stmt->fetchAll();
}

/* ================================================================
 * FLASH MESSAGES
 * ================================================================ */

/**
 * Set a flash message
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash_' . $type] = $message;
}

/**
 * Get and clear a flash message
 */
function getFlash(string $type): ?string
{
    $key = 'flash_' . $type;
    if (isset($_SESSION[$key])) {
        $msg = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $msg;
    }
    return null;
}

/**
 * Render flash messages as HTML
 */
function renderFlashMessages(): string
{
    $html = '';
    foreach (['success', 'error', 'warning', 'info'] as $type) {
        $msg = getFlash($type);
        if ($msg) {
            $cssClass = $type === 'error' ? 'danger' : $type;
            $html .= '<div class="alert alert-' . $cssClass . ' alert-dismissible">';
            $html .= sanitize($msg);
            $html .= '<button class="alert-close" onclick="this.parentElement.remove()">&times;</button>';
            $html .= '</div>';
        }
    }
    return $html;
}

/* ================================================================
 * OTP FUNCTIONS
 * ================================================================ */

/**
 * Generate a random numeric OTP
 */
function generateOTP(int $length = 6): string
{
    $otp = '';
    for ($i = 0; $i < $length; $i++) {
        $otp .= random_int(0, 9);
    }
    return $otp;
}

/**
 * Store OTP in database
 */
function storeOTP(PDO $pdo, string $email, string $otp, string $purpose, ?int $userId = null): bool
{
    // Invalidate old OTPs for this email + purpose
    $stmt = $pdo->prepare(
        "UPDATE otps SET used = 1 WHERE email = :email AND purpose = :purpose AND used = 0"
    );
    $stmt->execute(['email' => $email, 'purpose' => $purpose]);

    // Insert new OTP — use MySQL NOW() so expiry check with NOW() is consistent
    $interval = (int) OTP_EXPIRY_MINUTES;
    $stmt = $pdo->prepare(
        "INSERT INTO otps (user_id, email, otp_code, purpose, expires_at)
         VALUES (:user_id, :email, :otp_code, :purpose, DATE_ADD(NOW(), INTERVAL {$interval} MINUTE))"
    );
    return $stmt->execute([
        'user_id'  => $userId,
        'email'    => $email,
        'otp_code' => $otp,
        'purpose'  => $purpose,
    ]);
}

/**
 * Verify OTP from database
 */
function verifyOTP(PDO $pdo, string $email, string $otp, string $purpose): bool
{
    $stmt = $pdo->prepare(
        "SELECT id FROM otps
         WHERE email = :email AND otp_code = :otp AND purpose = :purpose
           AND used = 0 AND expires_at > NOW()
         ORDER BY created_at DESC LIMIT 1"
    );
    $stmt->execute(['email' => $email, 'otp' => $otp, 'purpose' => $purpose]);
    $row = $stmt->fetch();

    if ($row) {
        // Mark OTP as used
        $update = $pdo->prepare("UPDATE otps SET used = 1 WHERE id = :id");
        $update->execute(['id' => $row['id']]);
        return true;
    }

    return false;
}

/* ================================================================
 * FILE UPLOAD HELPERS
 * ================================================================ */

/**
 * Handle secure file upload
 *
 * @return array ['success' => bool, 'file_name' => string, 'file_path' => string, 'error' => string]
 */
function handleFileUpload(array $file, string $subDir = ''): array
{
    $result = ['success' => false, 'file_name' => '', 'file_path' => '', 'error' => ''];

    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['error'] = 'File upload error code: ' . $file['error'];
        return $result;
    }

    // Validate file size
    if ($file['size'] > MAX_FILE_SIZE) {
        $result['error'] = 'File size exceeds maximum allowed (' . (MAX_FILE_SIZE / 1024 / 1024) . ' MB).';
        return $result;
    }

    // Validate MIME type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, ALLOWED_FILE_TYPES, true)) {
        $result['error'] = 'Invalid file type. Only PDF files are allowed.';
        return $result;
    }

    // Validate extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_FILE_EXTENSIONS, true)) {
        $result['error'] = 'Invalid file extension.';
        return $result;
    }

    // Build destination path
    $targetDir = UPLOAD_DIR . ($subDir ? rtrim($subDir, '/') . '/' : '');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    // Generate unique filename
    $uniqueName = uniqid('donor_', true) . '.' . $ext;
    $targetPath = $targetDir . $uniqueName;

    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        $result['success']   = true;
        $result['file_name'] = $uniqueName;
        $result['file_path'] = ($subDir ? $subDir . '/' : '') . $uniqueName;
    } else {
        $result['error'] = 'Failed to move uploaded file.';
    }

    return $result;
}

/* ================================================================
 * PAGINATION HELPER
 * ================================================================ */

/**
 * Generate pagination data
 */
function paginate(int $totalItems, int $currentPage = 1, int $perPage = 15): array
{
    $totalPages = max(1, (int) ceil($totalItems / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset = ($currentPage - 1) * $perPage;

    return [
        'total_items'  => $totalItems,
        'total_pages'  => $totalPages,
        'current_page' => $currentPage,
        'per_page'     => $perPage,
        'offset'       => $offset,
    ];
}

/**
 * Render pagination links
 */
function renderPagination(array $pagination, string $baseUrl): string
{
    if ($pagination['total_pages'] <= 1) {
        return '';
    }

    $html = '<nav class="pagination">';
    $page = $pagination['current_page'];
    $total = $pagination['total_pages'];
    $sep = strpos($baseUrl, '?') !== false ? '&' : '?';

    // Previous
    if ($page > 1) {
        $html .= '<a href="' . $baseUrl . $sep . 'page=' . ($page - 1) . '" class="page-link">&laquo; Prev</a>';
    }

    // Page numbers
    $start = max(1, $page - 2);
    $end = min($total, $page + 2);

    if ($start > 1) {
        $html .= '<a href="' . $baseUrl . $sep . 'page=1" class="page-link">1</a>';
        if ($start > 2) {
            $html .= '<span class="page-ellipsis">…</span>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $page ? ' active' : '';
        $html .= '<a href="' . $baseUrl . $sep . 'page=' . $i . '" class="page-link' . $active . '">' . $i . '</a>';
    }

    if ($end < $total) {
        if ($end < $total - 1) {
            $html .= '<span class="page-ellipsis">…</span>';
        }
        $html .= '<a href="' . $baseUrl . $sep . 'page=' . $total . '" class="page-link">' . $total . '</a>';
    }

    // Next
    if ($page < $total) {
        $html .= '<a href="' . $baseUrl . $sep . 'page=' . ($page + 1) . '" class="page-link">Next &raquo;</a>';
    }

    $html .= '</nav>';
    return $html;
}

/* ================================================================
 * NOTIFICATION HELPERS
 * ================================================================ */

/**
 * Create a notification for a user
 */
function createNotification(PDO $pdo, int $userId, string $title, string $message, ?string $link = null): bool
{
    $stmt = $pdo->prepare(
        "INSERT INTO notifications (user_id, title, message, link) VALUES (:uid, :title, :msg, :link)"
    );
    return $stmt->execute([
        'uid'   => $userId,
        'title' => $title,
        'msg'   => $message,
        'link'  => $link,
    ]);
}

/**
 * Get unread notification count
 */
function getUnreadNotificationCount(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
    $stmt->execute(['uid' => $userId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Get user notifications
 */
function getUserNotifications(PDO $pdo, int $userId, int $limit = 20): array
{
    $stmt = $pdo->prepare(
        "SELECT * FROM notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT :lim"
    );
    $stmt->bindValue('uid', $userId, PDO::PARAM_INT);
    $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Redirect helper
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Get current URL path for active menu highlighting
 */
function isActive(string $path): string
{
    $current = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    return (strpos($current, $path) !== false) ? 'active' : '';
}

