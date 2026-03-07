<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();

$pdo = getDBConnection();
$isLimitedView = hasAnyRole([ROLE_IES, ROLE_MEMBER]); 


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    $action    = $_POST['action'] ?? '';
    $expenseId = (int) ($_POST['expense_id'] ?? 0);

    if ($expenseId > 0) {
        if ($action === 'verify' && canVerifyExpense()) {
            $stmt = $pdo->prepare(
                "UPDATE expenses SET status = 'Verified', verified_by = :uid, verified_at = NOW()
                 WHERE id = :id AND status = 'Pending'"
            );
            $stmt->execute(['uid' => $user['id'], 'id' => $expenseId]);
            setFlash('success', 'Expense verified successfully.');
        } elseif ($action === 'pay' && canMarkPaid()) {
            $stmt = $pdo->prepare(
                "UPDATE expenses SET status = 'Paid', paid_by = :uid, paid_at = NOW()
                 WHERE id = :id AND status = 'Verified'"
            );
            $stmt->execute(['uid' => $user['id'], 'id' => $expenseId]);
            setFlash('success', 'Expense marked as paid.');
        }
    }

    redirect(BASE_URL . '/modules/payment/expenses.php?' . http_build_query($_GET));
}


$filterMonth  = sanitize($_GET['month'] ?? '');
$filterStatus = sanitize($_GET['status'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));

$where  = [];
$params = [];


if ($isLimitedView) {
    $where[] = "e.submitted_by = :submitter";
    $params['submitter'] = $user['id'];
}

if ($filterMonth) {
    $where[]  = "DATE_FORMAT(e.expense_date, '%Y-%m') = :month";
    $params['month'] = $filterMonth;
}
if ($filterStatus && in_array($filterStatus, ['Pending', 'Verified', 'Paid'])) {
    $where[]  = "e.status = :status";
    $params['status'] = $filterStatus;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';


$countStmt = $pdo->prepare("SELECT COUNT(*) FROM expenses e {$whereSQL}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pagination = paginate($total, $page, 15);


$sql = "SELECT e.*, u.name AS submitted_by_name,
               v.name AS verified_by_name, p.name AS paid_by_name
        FROM expenses e
        JOIN users u ON e.submitted_by = u.id
        LEFT JOIN users v ON e.verified_by = v.id
        LEFT JOIN users p ON e.paid_by = p.id
        {$whereSQL}
        ORDER BY e.expense_date DESC
        LIMIT :offset, :limit";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue('offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->bindValue('limit', $pagination['per_page'], PDO::PARAM_INT);
$stmt->execute();
$expenses = $stmt->fetchAll();

$monthOptions = getMonthOptions($pdo, 'expenses', 'expense_date');

$pageTitle = $isLimitedView ? 'My Expenses' : 'Expenses';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2><?= $isLimitedView ? 'My Expenses' : 'Expense Records' ?></h2>
    <div class="page-actions">
        <a href="<?= BASE_URL ?>/modules/payment/add_expense.php" class="btn btn-primary">+ Add Expense</a>
        <?php if (!$isLimitedView): ?>
            <a href="<?= BASE_URL ?>/modules/payment/index.php" class="btn btn-outline">← Back</a>
        <?php endif; ?>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label>Month</label>
                <select name="month">
                    <option value="">All Months</option>
                    <?php foreach ($monthOptions as $mo): ?>
                        <option value="<?= $mo['month_key'] ?>" <?= $filterMonth === $mo['month_key'] ? 'selected' : '' ?>>
                            <?= sanitize($mo['month_label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="">All</option>
                    <option value="Pending" <?= $filterStatus === 'Pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="Verified" <?= $filterStatus === 'Verified' ? 'selected' : '' ?>>Verified</option>
                    <option value="Paid" <?= $filterStatus === 'Paid' ? 'selected' : '' ?>>Paid</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="<?= BASE_URL ?>/modules/payment/expenses.php" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<!-- Expense Table -->
<div class="card">
    <div class="card-body">
        <?php if (empty($expenses)): ?>
            <p class="text-muted text-center">No expense records found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Name</th>
                            <th>Purpose</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Submitted By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($expenses as $i => $e): ?>
                            <tr>
                                <td><?= $pagination['offset'] + $i + 1 ?></td>
                                <td><?= formatDate($e['expense_date']) ?></td>
                                <td><?= sanitize($e['name']) ?></td>
                                <td><?= sanitize($e['purpose']) ?></td>
                                <td class="text-right">৳<?= number_format($e['amount'], 2) ?></td>
                                <td>
                                    <span class="status-badge status-<?= strtolower($e['status']) ?>">
                                        <?= $e['status'] ?>
                                    </span>
                                </td>
                                <td><?= sanitize($e['submitted_by_name']) ?></td>
                                <td class="actions">
                                    <?php if ($e['status'] === 'Pending' && canVerifyExpense()): ?>
                                        <form method="POST" class="inline-form" onsubmit="return confirm('Verify this expense?')">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="expense_id" value="<?= $e['id'] ?>">
                                            <input type="hidden" name="action" value="verify">
                                            <button type="submit" class="btn btn-xs btn-success">✓ Verify</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($e['status'] === 'Verified' && canMarkPaid()): ?>
                                        <form method="POST" class="inline-form" onsubmit="return confirm('Mark as paid?')">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="expense_id" value="<?= $e['id'] ?>">
                                            <input type="hidden" name="action" value="pay">
                                            <button type="submit" class="btn btn-xs btn-primary">💰 Pay</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($e['status'] === 'Paid'): ?>
                                        <small class="text-muted">
                                            V: <?= sanitize($e['verified_by_name'] ?? '—') ?><br>
                                            P: <?= sanitize($e['paid_by_name'] ?? '—') ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= renderPagination($pagination, BASE_URL . '/modules/payment/expenses.php?' . http_build_query(array_filter(['month' => $filterMonth, 'status' => $filterStatus]))) ?>
        <?php endif; ?>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
