<?php
/**
 * CSRF Protection
 * Generates and validates CSRF tokens for all forms.
 */

if (!defined('BASE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

/**
 * Generate a CSRF token and store in session
 */
function generateCSRFToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Get hidden input HTML for CSRF token
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . generateCSRFToken() . '">';
}

/**
 * Validate CSRF token from POST request
 */
function validateCSRFToken(): bool
{
    if (
        empty($_POST['csrf_token']) ||
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        return false;
    }
    return true;
}

/**
 * Enforce CSRF validation — abort on failure
 */
function enforceCSRF(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validateCSRFToken()) {
        http_response_code(403);
        setFlash('error', 'Invalid security token. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? BASE_URL);
    }
}

