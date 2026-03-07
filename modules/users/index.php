<?php
require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();
requireRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY]);

$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_role') {
    enforceCSRF();

    $targetUserId = (int) ($_POST['user_id'] ?? 0);
    $newRoleId    = (int) ($_POST['role_id'] ?? 0);

    if ($newRoleId < 1 || $newRoleId > 5) {
        setFlash('error', 'Invalid role selected.');
        redirect(BASE_URL . '/modules/users/index.php');
    }

    if ($targetUserId === (int) $user['id']) {
        setFlash('error', 'You cannot change your own role.');
        redirect(BASE_URL . '/modules/users/index.php');
    }

    if (in_array($newRoleId, [ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY]) && !hasRole(ROLE_PRESIDENT)) {
        setFlash('error', 'Only the President can assign President or General Secretary roles.');
        redirect(BASE_URL . '/modules/users/index.php');
    }

    $stmt = $pdo->prepare("UPDATE users SET role_id = :role WHERE id = :id AND is_active = 1");
    $stmt->execute(['role' => $newRoleId, 'id' => $targetUserId]);

    if ($stmt->rowCount() > 0) {
        $roleStmt = $pdo->prepare("SELECT role_name FROM roles WHERE id = :id");
        $roleStmt->execute(['id' => $newRoleId]);
        $roleName = $roleStmt->fetchColumn();

        createNotification($pdo, $targetUserId, 'Role Updated',
            'Your role has been changed to ' . getRoleDisplayName($roleName) . '.',
            BASE_URL . '/modules/dashboard/index.php'
        );

        setFlash('success', 'User role updated successfully.');
    } else {
        setFlash('error', 'Failed to update role. User not found or inactive.');
    }

    redirect(BASE_URL . '/modules/users/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_active') {
    enforceCSRF();

    $targetUserId = (int) ($_POST['user_id'] ?? 0);

    if ($targetUserId === (int) $user['id']) {
        setFlash('error', 'You cannot deactivate your own account.');
        redirect(BASE_URL . '/modules/users/index.php');
    }

    $stmt = $pdo->prepare("SELECT is_active FROM users WHERE id = :id");
    $stmt->execute(['id' => $targetUserId]);
    $current = $stmt->fetch();

    if ($current) {
        $newStatus = $current['is_active'] ? 0 : 1;
        $update = $pdo->prepare("UPDATE users SET is_active = :status WHERE id = :id");
        $update->execute(['status' => $newStatus, 'id' => $targetUserId]);

        $statusText = $newStatus ? 'activated' : 'deactivated';
        setFlash('success', "User {$statusText} successfully.");
    } else {
        setFlash('error', 'User not found.');
    }

    redirect(BASE_URL . '/modules/users/index.php');
}

$search = sanitize($_GET['search'] ?? '');
$filterRole = (int) ($_GET['role'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where .= " AND (u.name LIKE :search1 OR u.email LIKE :search2 OR u.username LIKE :search3)";
    $params['search1'] = '%' . $search . '%';
    $params['search2'] = '%' . $search . '%';
    $params['search3'] = '%' . $search . '%';
}
if ($filterRole > 0) {
    $where .= " AND u.role_id = :role";
    $params['role'] = $filterRole;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users u {$where}");
$countStmt->execute($params);
$totalUsers = (int) $countStmt->fetchColumn();
$pagination = paginate($totalUsers, $page, 15);

$sql = "SELECT u.*, r.role_name
        FROM users u
        JOIN roles r ON u.role_id = r.id
        {$where}
        ORDER BY u.role_id ASC, u.name ASC
        LIMIT {$pagination['per_page']} OFFSET {$pagination['offset']}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$rolesStmt = $pdo->query("SELECT * FROM roles ORDER BY id ASC");
$roles = $rolesStmt->fetchAll();

$pageTitle = 'User Management';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>User Management</h2>
    <p class="text-muted">Manage members and assign committee roles</p>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="filter-form" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
            <div class="form-group" style="flex: 1; min-width: 200px; margin-bottom: 0;">
                <label for="search">Search</label>
                <input type="text" id="search" name="search" value="<?= sanitize($search) ?>"
                       placeholder="Name, email, or username">
            </div>
            <div class="form-group" style="min-width: 160px; margin-bottom: 0;">
                <label for="role">Role</label>
                <select id="role" name="role">
                    <option value="0">All Roles</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= $filterRole === (int) $r['id'] ? 'selected' : '' ?>>
                            <?= getRoleDisplayName($r['role_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary" style="margin-bottom: 0;">Filter</button>
            <?php if (!empty($search) || $filterRole > 0): ?>
                <a href="<?= BASE_URL ?>/modules/users/index.php" class="btn btn-outline" style="margin-bottom: 0;">Clear</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Users Table -->
<div class="card">
    <div class="card-header">
        <h3>Users (<?= $totalUsers ?>)</h3>
    </div>
    <div class="card-body">
        <?php if (empty($users)): ?>
            <p class="text-muted text-center">No users found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Username</th>
                            <th>Blood Group</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr class="<?= !$u['is_active'] ? 'row-inactive' : '' ?>">
                                <td>
                                    <strong><?= sanitize($u['name']) ?></strong>
                                    <br><small class="text-muted"><?= sanitize($u['department']) ?> — <?= sanitize($u['session_year']) ?></small>
                                </td>
                                <td>
                                    <?= sanitize($u['email']) ?>
                                    <?php if (!$u['email_verified']): ?>
                                        <br><small class="text-danger">⚠ Not verified</small>
                                    <?php endif; ?>
                                </td>
                                <td><?= $u['username'] ? sanitize($u['username']) : '<span class="text-muted">—</span>' ?></td>
                                <td><span class="blood-badge"><?= sanitize($u['blood_group']) ?></span></td>
                                <td>
                                    <?php if ($u['id'] != $user['id']): ?>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Change this user\'s role?')">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="update_role">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <select name="role_id" onchange="this.form.submit()" class="role-select">
                                                <?php foreach ($roles as $r): ?>
                                                    <?php
                                                    if (in_array($r['id'], [ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY]) && !hasRole(ROLE_PRESIDENT)) {
                                                        if ((int) $u['role_id'] !== (int) $r['id']) continue;
                                                    }
                                                    ?>
                                                    <option value="<?= $r['id'] ?>" <?= (int) $u['role_id'] === (int) $r['id'] ? 'selected' : '' ?>>
                                                        <?= getRoleDisplayName($r['role_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
                                    <?php else: ?>
                                        <span class="status-badge status-open"><?= getRoleDisplayName($u['role_name']) ?></span>
                                        <small class="text-muted">(You)</small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['is_active'] && $u['credentials_set']): ?>
                                        <span class="status-badge status-fulfilled">Active</span>
                                    <?php elseif ($u['is_active'] && !$u['credentials_set']): ?>
                                        <span class="status-badge status-in-progress">Pending</span>
                                    <?php else: ?>
                                        <span class="status-badge status-cancelled">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['id'] != $user['id']): ?>
                                        <form method="POST" style="display: inline;"
                                              onsubmit="return confirm('<?= $u['is_active'] ? 'Deactivate' : 'Activate' ?> this user?')">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="toggle_active">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn btn-xs <?= $u['is_active'] ? 'btn-danger' : 'btn-primary' ?>">
                                                <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?= renderPagination($pagination, BASE_URL . '/modules/users/index.php?' . http_build_query(array_filter(['search' => $search, 'role' => $filterRole]))) ?>
        <?php endif; ?>
    </div>
</div>

<style>
    .role-select {
        padding: 4px 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 13px;
        cursor: pointer;
    }
    .row-inactive {
        opacity: 0.5;
    }
</style>

<?php include BASE_PATH . '/includes/footer.php'; ?>
