<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();
$pdo  = getDBConnection();


$filterMonth = sanitize($_GET['month'] ?? '');
$filterBlood = sanitize($_GET['blood_group'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));


$where  = [];
$params = [];

if ($filterMonth) {
    $where[]  = "DATE_FORMAT(t.donation_date, '%Y-%m') = :month";
    $params['month'] = $filterMonth;
}
if ($filterBlood && isValidBloodGroup($filterBlood)) {
    $where[]  = "t.blood_group = :blood";
    $params['blood'] = $filterBlood;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';


$countStmt = $pdo->prepare("SELECT COUNT(*) FROM transfusions t {$whereSQL}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$pagination = paginate($total, $page, 15);


$sql = "SELECT t.*, u.name AS added_by_name,
               DATEDIFF(t.due_date, CURDATE()) AS days_until_due
        FROM transfusions t
        JOIN users u ON t.added_by = u.id
        {$whereSQL}
        ORDER BY t.due_date ASC
        LIMIT :offset, :limit";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue('offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->bindValue('limit', $pagination['per_page'], PDO::PARAM_INT);
$stmt->execute();
$transfusions = $stmt->fetchAll();


$monthOptions = getMonthOptions($pdo, 'transfusions', 'donation_date');


$bgStmt = $pdo->query(
    "SELECT blood_group, COUNT(*) AS count
     FROM transfusions
     GROUP BY blood_group
     ORDER BY count DESC"
);
$bloodGroupStats = $bgStmt->fetchAll();

$pageTitle = 'Transfusion Records';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Transfusion Module</h2>
    <div class="page-actions">
        <?php if (canManageTransfusion()): ?>
            <a href="<?= BASE_URL ?>/modules/transfusion/add.php" class="btn btn-primary">+ Add Transfusion</a>
        <?php endif; ?>
        <?php if (canDownloadTransfusionPDF()): ?>
            <a href="<?= BASE_URL ?>/modules/transfusion/report.php?month=<?= urlencode($filterMonth) ?>"
               class="btn btn-outline" target="_blank">📄 Generate Report</a>
        <?php endif; ?>
    </div>
</div>

<!-- Tab Navigation -->
<nav class="tab-nav">
    <a href="<?= BASE_URL ?>/modules/transfusion/index.php" class="tab-link active">🩸 Transfusion Records</a>
    <a href="<?= BASE_URL ?>/modules/transfusion/donors_data.php" class="tab-link">📋 Donors Data</a>
</nav>

<!-- Blood Group Analysis -->
<div class="card mb-4">
    <div class="card-header"><h3>Blood Group Analysis</h3></div>
    <div class="card-body">
        <div class="blood-analysis-grid">
            <?php foreach ($bloodGroupStats as $bg): ?>
                <div class="blood-stat-item">
                    <span class="blood-badge large"><?= sanitize($bg['blood_group']) ?></span>
                    <span class="blood-count"><?= $bg['count'] ?> donations</span>
                </div>
            <?php endforeach; ?>
            <?php if (empty($bloodGroupStats)): ?>
                <p class="text-muted">No data available yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label for="month">Month</label>
                <select name="month" id="month">
                    <option value="">All Months</option>
                    <?php foreach ($monthOptions as $mo): ?>
                        <option value="<?= $mo['month_key'] ?>" <?= $filterMonth === $mo['month_key'] ? 'selected' : '' ?>>
                            <?= sanitize($mo['month_label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="blood_group">Blood Group</label>
                <select name="blood_group" id="blood_group">
                    <option value="">All Groups</option>
                    <?php foreach (BLOOD_GROUPS as $bg): ?>
                        <option value="<?= $bg ?>" <?= $filterBlood === $bg ? 'selected' : '' ?>><?= $bg ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="<?= BASE_URL ?>/modules/transfusion/index.php" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<!-- Transfusion Table -->
<div class="card">
    <div class="card-body">
        <?php if (empty($transfusions)): ?>
            <p class="text-muted text-center">No transfusion records found.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Donor Name</th>
                            <th>Blood Group</th>
                            <th>Dept/Address</th>
                            <th>Contact</th>
                            <th>Donation Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transfusions as $i => $t): ?>
                            <?php
                            $daysLeft = (int) $t['days_until_due'];
                            $urgency = $daysLeft < 0 ? 'overdue' : ($daysLeft <= 7 ? 'urgent' : ($daysLeft <= 30 ? 'soon' : 'normal'));
                            ?>
                            <tr>
                                <td><?= $pagination['offset'] + $i + 1 ?></td>
                                <td><strong><?= sanitize($t['donor_name']) ?></strong></td>
                                <td><span class="blood-badge"><?= sanitize($t['blood_group']) ?></span></td>
                                <td><?= sanitize($t['address_dept']) ?></td>
                                <td><?= sanitize($t['contact']) ?></td>
                                <td><?= formatDate($t['donation_date']) ?></td>
                                <td>
                                    <span class="due-badge badge-<?= $urgency ?>">
                                        <?= formatDate($t['due_date']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($daysLeft < 0): ?>
                                        <span class="status-badge status-overdue">Eligible</span>
                                    <?php else: ?>
                                        <span class="status-badge status-<?= $urgency ?>"><?= $daysLeft ?> days</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <?php if (canManageTransfusion()): ?>
                                        <a href="<?= BASE_URL ?>/modules/transfusion/upload.php?id=<?= $t['id'] ?>"
                                           class="btn btn-xs btn-outline" title="Upload PDF">📎</a>
                                    <?php endif; ?>
                                    <?php if (canDownloadTransfusionPDF()): ?>
                                        <a href="<?= BASE_URL ?>/modules/transfusion/download.php?tid=<?= $t['id'] ?>"
                                           class="btn btn-xs btn-outline" title="Download PDF">⬇</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?= renderPagination($pagination, BASE_URL . '/modules/transfusion/index.php?' . http_build_query(array_filter(['month' => $filterMonth, 'blood_group' => $filterBlood]))) ?>
        <?php endif; ?>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
