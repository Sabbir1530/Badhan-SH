<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();


$pdo = getDBConnection();
$isLimitedView = hasAnyRole([ROLE_IES, ROLE_MEMBER]);

$filterMonth = sanitize($_GET['month'] ?? date('Y-m'));
$monthLabel = (new DateTime($filterMonth . '-01'))->format('F Y');


if ($isLimitedView) {
    
    $expStmt = $pdo->prepare(
        "SELECT e.*, u.name AS submitted_by_name
         FROM expenses e
         JOIN users u ON e.submitted_by = u.id
         WHERE DATE_FORMAT(e.expense_date, '%Y-%m') = :month AND e.submitted_by = :uid
         ORDER BY e.expense_date ASC"
    );
    $expStmt->execute(['month' => $filterMonth, 'uid' => $user['id']]);
} else {
    
    $expStmt = $pdo->prepare(
        "SELECT e.*, u.name AS submitted_by_name
         FROM expenses e
         JOIN users u ON e.submitted_by = u.id
         WHERE DATE_FORMAT(e.expense_date, '%Y-%m') = :month AND e.status = 'Paid'
         ORDER BY e.expense_date ASC"
    );
    $expStmt->execute(['month' => $filterMonth]);
}
$expenses = $expStmt->fetchAll();
$totalExpense = array_sum(array_column($expenses, 'amount'));


$earnings = [];
$totalEarning = 0;
$overallBalance = 0;
if (!$isLimitedView) {
    $earnStmt = $pdo->prepare(
        "SELECT ea.*, u.name AS added_by_name
         FROM earnings ea
         JOIN users u ON ea.added_by = u.id
         WHERE DATE_FORMAT(ea.earning_date, '%Y-%m') = :month
         ORDER BY ea.earning_date ASC"
    );
    $earnStmt->execute(['month' => $filterMonth]);
    $earnings = $earnStmt->fetchAll();
    $totalEarning = array_sum(array_column($earnings, 'amount'));

    
    $overallExpense = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE status='Paid'")->fetchColumn();
    $overallEarning = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM earnings")->fetchColumn();
    $overallBalance = $overallEarning - $overallExpense;
}


$allMonths = $pdo->query(
    "SELECT DISTINCT DATE_FORMAT(d, '%Y-%m') AS mk, DATE_FORMAT(d, '%M %Y') AS ml FROM (
        SELECT expense_date AS d FROM expenses
        UNION
        SELECT earning_date AS d FROM earnings
    ) AS dates ORDER BY mk DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $isLimitedView ? 'My Expense Report' : 'Financial Memo' ?> — <?= sanitize($monthLabel) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #333; padding: 20px; }
        .no-print { text-align: center; margin-bottom: 20px; }
        .no-print button, .no-print select { padding: 8px 20px; border: 1px solid #ccc; border-radius: 4px; font-size: 13px; cursor: pointer; }
        .no-print button.primary { background: #c0392b; color: #fff; border-color: #c0392b; }
        .memo-header { text-align: center; border-bottom: 3px double #c0392b; padding-bottom: 15px; margin-bottom: 20px; }
        .memo-header h1 { color: #c0392b; font-size: 22px; }
        .memo-header h2 { font-size: 15px; color: #555; margin-top: 4px; }
        .memo-header p { font-size: 11px; color: #888; margin-top: 4px; }
        .section { margin-bottom: 25px; }
        .section h3 { font-size: 14px; color: #c0392b; border-bottom: 1px solid #eee; padding-bottom: 5px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #dee2e6; padding: 5px 10px; text-align: left; font-size: 11px; }
        th { background: #c0392b; color: #fff; }
        tr:nth-child(even) { background: #f8f9fa; }
        .text-right { text-align: right; }
        .total-row { font-weight: bold; background: #f0f0f0 !important; }
        .summary-box { display: flex; gap: 20px; flex-wrap: wrap; margin-top: 20px; }
        .summary-item { background: #f8f9fa; border: 1px solid #dee2e6; padding: 12px 20px; border-radius: 6px; flex: 1; min-width: 180px; text-align: center; }
        .summary-item .label { font-size: 11px; color: #666; }
        .summary-item .value { font-size: 18px; font-weight: bold; color: #333; }
        .summary-item.balance .value { color: #27ae60; }
        .footer { text-align: center; margin-top: 40px; padding-top: 15px; border-top: 2px solid #c0392b; font-size: 10px; color: #888; }
        .signature-area { display: flex; justify-content: space-between; margin-top: 60px; }
        .signature-box { text-align: center; width: 200px; }
        .signature-box .line { border-top: 1px solid #333; margin-top: 40px; padding-top: 5px; }
        @media print { .no-print { display: none; } body { padding: 15px; } }
    </style>
</head>
<body>
    <div class="no-print">
        <form method="GET" style="display:inline;">
            <select name="month" onchange="this.form.submit()">
                <?php foreach ($allMonths as $m): ?>
                    <option value="<?= $m['mk'] ?>" <?= $filterMonth === $m['mk'] ? 'selected' : '' ?>><?= sanitize($m['ml']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <button class="primary" onclick="window.print()">🖨️ Print / Save as PDF</button>
        <button onclick="window.close()">Close</button>
    </div>

    <div class="memo-header">
        <h1><?= APP_FULL_NAME ?></h1>
        <h2><?= $isLimitedView ? 'My Expense Report' : 'Financial Memo' ?> — <?= sanitize($monthLabel) ?></h2>
        <p>Generated on <?= date('d F Y, h:i A') ?> by <?= sanitize($user['name']) ?></p>
    </div>

    <!-- Expenses -->
    <div class="section">
        <h3><?= $isLimitedView ? 'My Expenses' : 'Expenses' ?></h3>
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Date</th><th>Name</th><th>Purpose</th>
                    <th class="text-right">Amount (৳)</th>
                    <?php if ($isLimitedView): ?><th>Status</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($expenses)): ?>
                    <tr><td colspan="<?= $isLimitedView ? 6 : 5 ?>" style="text-align:center;">No expenses this month.</td></tr>
                <?php else: ?>
                    <?php foreach ($expenses as $i => $e): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= formatDate($e['expense_date']) ?></td>
                            <td><?= sanitize($e['name']) ?></td>
                            <td><?= sanitize($e['purpose']) ?></td>
                            <td class="text-right"><?= number_format($e['amount'], 2) ?></td>
                            <?php if ($isLimitedView): ?><td><?= sanitize($e['status']) ?></td><?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td colspan="4" class="text-right">Total Expenses</td>
                        <td class="text-right">৳<?= number_format($totalExpense, 2) ?></td>
                        <?php if ($isLimitedView): ?><td></td><?php endif; ?>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (!$isLimitedView): ?>
    <!-- Earnings (full access only) -->
    <div class="section">
        <h3>Earnings</h3>
        <table>
            <thead>
                <tr><th>#</th><th>Date</th><th>Name</th><th>Purpose</th><th class="text-right">Amount (৳)</th></tr>
            </thead>
            <tbody>
                <?php if (empty($earnings)): ?>
                    <tr><td colspan="5" style="text-align:center;">No earnings this month.</td></tr>
                <?php else: ?>
                    <?php foreach ($earnings as $i => $e): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= formatDate($e['earning_date']) ?></td>
                            <td><?= sanitize($e['name']) ?></td>
                            <td><?= sanitize($e['purpose']) ?></td>
                            <td class="text-right"><?= number_format($e['amount'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="total-row">
                        <td colspan="4" class="text-right">Total Earnings</td>
                        <td class="text-right">৳<?= number_format($totalEarning, 2) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Summary -->
    <div class="section">
        <h3>Fund Summary</h3>
        <div class="summary-box">
            <div class="summary-item">
                <div class="label">Month Expense</div>
                <div class="value">৳<?= number_format($totalExpense, 2) ?></div>
            </div>
            <div class="summary-item">
                <div class="label">Month Earning</div>
                <div class="value">৳<?= number_format($totalEarning, 2) ?></div>
            </div>
            <div class="summary-item">
                <div class="label">Month Net</div>
                <div class="value">৳<?= number_format($totalEarning - $totalExpense, 2) ?></div>
            </div>
            <div class="summary-item balance">
                <div class="label">Overall Balance</div>
                <div class="value">৳<?= number_format($overallBalance, 2) ?></div>
            </div>
        </div>
    </div>

    <!-- Signature Area -->
    <div class="signature-area">
        <div class="signature-box">
            <div class="line">Treasurer</div>
        </div>
        <div class="signature-box">
            <div class="line">General Secretary</div>
        </div>
        <div class="signature-box">
            <div class="line">President</div>
        </div>
    </div>
    <?php endif; ?>

    <div class="footer">
        <p><?= APP_FULL_NAME ?> &mdash; Confidential Financial Document</p>
    </div>
</body>
</html>
