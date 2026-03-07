<?php
/**
 * Role-Based Access Control (RBAC)
 * Middleware-style role checking functions.
 */

if (!defined('BASE_PATH')) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

/**
 * Check if user has a specific role
 */
function hasRole(int $roleId): bool
{
    return isset($_SESSION['role_id']) && (int) $_SESSION['role_id'] === $roleId;
}

/**
 * Check if user has any of the given roles
 */
function hasAnyRole(array $roleIds): bool
{
    return isset($_SESSION['role_id']) && in_array((int) $_SESSION['role_id'], $roleIds, true);
}

/**
 * Check if user has full access (President or General Secretary)
 */
function hasFullAccess(): bool
{
    return hasAnyRole(FULL_ACCESS_ROLES);
}

/**
 * Check if user can see financial statistics on dashboard
 * President, GS, Treasurer
 */
function canSeeFinancialStats(): bool
{
    return hasAnyRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER]);
}

/**
 * Check if user can see requisition/transfusion stats on dashboard
 * President, GS, Treasurer, IES (not Member)
 */
function canSeeOperationalStats(): bool
{
    return hasAnyRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER, ROLE_IES]);
}

/**
 * Check if user can access transfusion module
 * All roles can now access
 */
function canAccessTransfusion(): bool
{
    return hasAnyRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_IES, ROLE_TREASURER, ROLE_MEMBER]);
}

/**
 * Check if user can manage transfusions (add/edit)
 * President, GS, Treasurer, IES, and Members can add
 */
function canManageTransfusion(): bool
{
    return hasAnyRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER, ROLE_IES, ROLE_MEMBER]);
}

/**
 * Check if user can download transfusion PDFs
 */
function canDownloadTransfusionPDF(): bool
{
    return hasAnyRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_IES]);
}

/**
 * Check if user can upload transfusion PDFs
 */
function canUploadTransfusionPDF(): bool
{
    return hasAnyRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_IES]);
}

/**
 * Check if user can access the full payment module dashboard
 * President, General Secretary, Treasurer
 */
function canAccessPayment(): bool
{
    return hasAnyRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER]);
}

/**
 * Check if user can submit expense requests
 * All authenticated roles
 */
function canSubmitExpense(): bool
{
    return hasAnyRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER, ROLE_IES, ROLE_MEMBER]);
}

/**
 * Check if user can verify expenses (President / GS)
 */
function canVerifyExpense(): bool
{
    return hasFullAccess();
}

/**
 * Check if user can mark expense as paid (Treasurer + President/GS)
 */
function canMarkPaid(): bool
{
    return hasAnyRole([ROLE_TREASURER, ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY]);
}

/**
 * Check if user can manage earnings
 */
function canManageEarnings(): bool
{
    return hasAnyRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER]);
}

/**
 * Check if user can see interested donors in requisitions
 * President, GS, IES only
 */
function canSeeInterestedDonors(): bool
{
    return hasAnyRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_IES]);
}

/**
 * Check if user can update requisition status
 */
function canUpdateRequisition(): bool
{
    return hasAnyRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_IES]);
}

/**
 * Check if user can manage users (assign roles)
 */
function canManageUsers(): bool
{
    return hasFullAccess();
}

/**
 * Check if user can manage committee
 */
function canManageCommittee(): bool
{
    return hasFullAccess();
}

/**
 * Require a specific role — redirect with error if not authorized
 */
function requireRole(array $allowedRoles, string $redirectUrl = ''): void
{
    if (!hasAnyRole($allowedRoles)) {
        setFlash('error', 'You do not have permission to access this resource.');
        $url = $redirectUrl ?: BASE_URL . '/modules/dashboard/index.php';
        redirect($url);
    }
}

/**
 * Get role display name
 */
function getRoleDisplayName(string $roleName): string
{
    $names = [
        'President'         => 'President',
        'General_Secretary' => 'General Secretary',
        'Treasurer'         => 'Treasurer',
        'IES'               => 'Information & Education Secretary',
        'Member'            => 'Member',
    ];
    return $names[$roleName] ?? $roleName;
}

/**
 * Get sidebar menu items based on user role
 */
function getMenuItems(int $roleId): array
{
    $menu = [
        [
            'label' => 'Dashboard',
            'icon'  => 'dashboard',
            'url'   => BASE_URL . '/modules/dashboard/index.php',
            'roles' => [ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER, ROLE_IES, ROLE_MEMBER],
        ],
        [
            'label' => 'Transfusion',
            'icon'  => 'blood',
            'url'   => BASE_URL . '/modules/transfusion/index.php',
            'roles' => [ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_IES, ROLE_MEMBER],
        ],
        [
            'label' => 'Payments',
            'icon'  => 'payment',
            'url'   => BASE_URL . '/modules/payment/index.php',
            'roles' => [ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER],
        ],
        [
            'label' => 'Expenses',
            'icon'  => 'expense',
            'url'   => BASE_URL . '/modules/payment/expenses.php',
            'roles' => [ROLE_IES, ROLE_MEMBER],
        ],
        [
            'label' => 'Requisitions',
            'icon'  => 'requisition',
            'url'   => BASE_URL . '/modules/requisition/index.php',
            'roles' => [ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER, ROLE_IES, ROLE_MEMBER],
        ],
        [
            'label' => 'Committee',
            'icon'  => 'committee',
            'url'   => BASE_URL . '/modules/committee/index.php',
            'roles' => [ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER, ROLE_IES, ROLE_MEMBER],
        ],
        [
            'label' => 'Users',
            'icon'  => 'users',
            'url'   => BASE_URL . '/modules/users/index.php',
            'roles' => [ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY],
        ],
    ];

    // Filter by role
    return array_filter($menu, function ($item) use ($roleId) {
        return in_array($roleId, $item['roles'], true);
    });
}

