<?php
if (!defined('BASE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

define('APP_NAME', 'Badhan – SH Unit');
define('APP_FULL_NAME', 'Badhan – Dr. Muhammad Shahidullah Hall Unit Management System');
define('APP_VERSION', '1.0.0');

define('BASE_URL', 'http://localhost/Badhan_SH');

define('UPLOAD_DIR', BASE_PATH . '/uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_FILE_TYPES', ['application/pdf']);
define('ALLOWED_FILE_EXTENSIONS', ['pdf']);

define('SESSION_TIMEOUT', 3600);
define('SESSION_NAME', 'BADHAN_SESSION');

define('OTP_LENGTH', 6);
define('OTP_EXPIRY_MINUTES', 5);

define('DONATION_INTERVAL_MONTHS', 4);

define('ROLE_PRESIDENT', 1);
define('ROLE_GENERAL_SECRETARY', 2);
define('ROLE_TREASURER', 3);
define('ROLE_IES', 4);
define('ROLE_MEMBER', 5);

define('FULL_ACCESS_ROLES', [ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY]);

define('BLOOD_GROUPS', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);

define('EXPENSE_STATUS_PENDING', 'Pending');
define('EXPENSE_STATUS_VERIFIED', 'Verified');
define('EXPENSE_STATUS_PAID', 'Paid');

define('REQ_STATUS_OPEN', 'Open');
define('REQ_STATUS_IN_PROGRESS', 'In Progress');
define('REQ_STATUS_FULFILLED', 'Managed');
define('REQ_STATUS_CANCELLED', 'Cancelled');
