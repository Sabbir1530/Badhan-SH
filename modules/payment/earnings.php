<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();
requireRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER]);

$pdo = getDBConnection();

$filterMonth = sanitize($_GET['month'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));

$where  = [];
$params = [];

if ($filterMonth) {
    $where[]  = "DATE_FORMAT(ea.earning_date, '%Y-%m') = :month";
    $params['month'] = $filterMonth;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM earnings ea {$whereSQL}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pagination = paginate($total, $page, 15);

$sql = "SELECT ea.*, u.name AS added_by_name
        FROM earnings ea
        JOIN users u ON ea.added_by = u.id
        {$whereSQL}
        ORDER BY ea.earning_date DESC
        LIMIT :offset, :limit";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue('offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->bindValue('limit', $pagination['per_page'], PDO::PARAM_INT);
$stmt->execute();
$earnings = $stmt->fetchAll();

$monthOptions = getMonthOptions($pdo, 'earnings', 'earning_date');

$pageTitle = 'Earnings';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Earning Records</h2>
    <div class="page-actions">
        <?php if (canManageEarnings()): ?>
            <a href="<?= BASE_URL ?>/modules/payment/add_earning.php" class="btn btn-primary">+ Add Earning</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/modules/payment/index.php" class="btn btn-outline">← Back</a>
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
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="<?= BASE_URL ?>/modules/payment/earnings.php" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($earnings)): ?>
            <p class="text-muted text-center">No earning records found.</p>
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
                            <th>Added By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($earnings as $i => $e): ?>
                            <tr>
                                <td><?= $pagination['offset'] + $i + 1 ?></td>
                                <td><?= formatDate($e['earning_date']) ?></td>
                                <td><?= sanitize($e['name']) ?></td>
                                <td><?= sanitize($e['purpose']) ?></td>
                                <td class="text-right">৳<?= number_format($e['amount'], 2) ?></td>
                                <td><?= sanitize($e['added_by_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?= renderPagination($pagination, BASE_URL . '/modules/payment/earnings.php?' . http_build_query(array_filter(['month' => $filterMonth]))) ?>
        <?php endif; ?>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
