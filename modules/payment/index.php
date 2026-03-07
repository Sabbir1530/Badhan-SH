<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();

if (hasAnyRole([ROLE_IES, ROLE_MEMBER])) {
    redirect(BASE_URL . '/modules/payment/expenses.php');
}
requireRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER]);

$pdo = getDBConnection();


$expStmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE status = 'Paid'");
$totalExpense = (float) $expStmt->fetchColumn();

$earnStmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM earnings");
$totalEarning = (float) $earnStmt->fetchColumn();

$balance = $totalEarning - $totalExpense;


$monthExpense = $pdo->query(
    "SELECT DATE_FORMAT(expense_date, '%Y-%m') AS month_key,
            DATE_FORMAT(expense_date, '%M %Y') AS month_label,
            SUM(amount) AS total
     FROM expenses WHERE status = 'Paid'
     GROUP BY month_key ORDER BY month_key DESC LIMIT 12"
)->fetchAll();

$monthEarning = $pdo->query(
    "SELECT DATE_FORMAT(earning_date, '%Y-%m') AS month_key,
            DATE_FORMAT(earning_date, '%M %Y') AS month_label,
            SUM(amount) AS total
     FROM earnings
     GROUP BY month_key ORDER BY month_key DESC LIMIT 12"
)->fetchAll();


$pendingStmt = $pdo->query("SELECT COUNT(*) FROM expenses WHERE status = 'Pending'");
$pendingCount = (int) $pendingStmt->fetchColumn();

$verifiedStmt = $pdo->query("SELECT COUNT(*) FROM expenses WHERE status = 'Verified'");
$verifiedCount = (int) $verifiedStmt->fetchColumn();

$pageTitle = 'Payments';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Payment Management</h2>
</div>

<!-- Fund Summary -->
<div class="stats-grid">
    <div class="stat-card stat-expense">
        <div class="stat-icon">💸</div>
        <div class="stat-info">
            <span class="stat-value">৳<?= number_format($totalExpense, 2) ?></span>
            <span class="stat-label">Total Expense (Paid)</span>
        </div>
    </div>
    <div class="stat-card stat-earning">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <span class="stat-value">৳<?= number_format($totalEarning, 2) ?></span>
            <span class="stat-label">Total Earning</span>
        </div>
    </div>
    <div class="stat-card stat-balance">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
            <span class="stat-value <?= $balance < 0 ? 'text-danger' : '' ?>">৳<?= number_format($balance, 2) ?></span>
            <span class="stat-label">Remaining Balance</span>
        </div>
    </div>
    <div class="stat-card stat-requisition">
        <div class="stat-icon">⏳</div>
        <div class="stat-info">
            <span class="stat-value"><?= $pendingCount ?> / <?= $verifiedCount ?></span>
            <span class="stat-label">Pending / Verified</span>
        </div>
    </div>
</div>

<!-- Quick Links -->
<div class="quick-links mt-4">
    <a href="<?= BASE_URL ?>/modules/payment/expenses.php" class="quick-link-card">
        <span class="ql-icon">📋</span>
        <span class="ql-title">Expenses</span>
        <span class="ql-desc">View & manage expense records</span>
    </a>
    <a href="<?= BASE_URL ?>/modules/payment/add_expense.php" class="quick-link-card">
        <span class="ql-icon">➕</span>
        <span class="ql-title">Add Expense</span>
        <span class="ql-desc">Submit a new expense</span>
    </a>
    <a href="<?= BASE_URL ?>/modules/payment/earnings.php" class="quick-link-card">
        <span class="ql-icon">💵</span>
        <span class="ql-title">Earnings</span>
        <span class="ql-desc">View earning records</span>
    </a>
    <a href="<?= BASE_URL ?>/modules/payment/add_earning.php" class="quick-link-card">
        <span class="ql-icon">➕</span>
        <span class="ql-title">Add Earning</span>
        <span class="ql-desc">Record a new earning</span>
    </a>
    <a href="<?= BASE_URL ?>/modules/payment/memo.php" class="quick-link-card" target="_blank">
        <span class="ql-icon">📄</span>
        <span class="ql-title">Generate Memo</span>
        <span class="ql-desc">Month-wise PDF memo</span>
    </a>
</div>

<!-- Month-wise Analysis -->
<div class="row mt-4">
    <div class="col-half">
        <div class="card">
            <div class="card-header"><h3>Monthly Expenses</h3></div>
            <div class="card-body">
                <?php if (empty($monthExpense)): ?>
                    <p class="text-muted">No expense data.</p>
                <?php else: ?>
                    <table class="table table-sm">
                        <thead><tr><th>Month</th><th>Amount</th></tr></thead>
                        <tbody>
                            <?php foreach ($monthExpense as $me): ?>
                                <tr>
                                    <td><?= sanitize($me['month_label']) ?></td>
                                    <td>৳<?= number_format($me['total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-half">
        <div class="card">
            <div class="card-header"><h3>Monthly Earnings</h3></div>
            <div class="card-body">
                <?php if (empty($monthEarning)): ?>
                    <p class="text-muted">No earning data.</p>
                <?php else: ?>
                    <table class="table table-sm">
                        <thead><tr><th>Month</th><th>Amount</th></tr></thead>
                        <tbody>
                            <?php foreach ($monthEarning as $me): ?>
                                <tr>
                                    <td><?= sanitize($me['month_label']) ?></td>
                                    <td>৳<?= number_format($me['total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
