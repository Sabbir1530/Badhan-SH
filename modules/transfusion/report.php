<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();
requireRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_IES]);

$pdo = getDBConnection();

$filterMonth = sanitize($_GET['month'] ?? '');


$where  = [];
$params = [];

if ($filterMonth) {
    $where[]  = "DATE_FORMAT(t.donation_date, '%Y-%m') = :month";
    $params['month'] = $filterMonth;
    $reportTitle = 'Transfusion Report — ' . (new DateTime($filterMonth . '-01'))->format('F Y');
} else {
    $reportTitle = 'Transfusion Report — All Records';
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT t.*, u.name AS added_by_name
     FROM transfusions t
     JOIN users u ON t.added_by = u.id
     {$whereSQL}
     ORDER BY t.donation_date ASC"
);
$stmt->execute($params);
$records = $stmt->fetchAll();


$bgSql = "SELECT blood_group, COUNT(*) AS count
           FROM transfusions
           {$whereSQL}
           GROUP BY blood_group ORDER BY count DESC";
$bgStmt = $pdo->prepare($bgSql);
$bgStmt->execute($params);
$bgSummary = $bgStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= sanitize($reportTitle) ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #333; padding: 20px; }
        .report-header { text-align: center; border-bottom: 3px double #c0392b; padding-bottom: 15px; margin-bottom: 20px; }
        .report-header h1 { color: #c0392b; font-size: 20px; }
        .report-header h2 { font-size: 14px; color: #555; margin-top: 5px; }
        .report-header p { font-size: 11px; color: #888; margin-top: 5px; }
        .summary { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .summary-item { background: #f8f9fa; border: 1px solid #dee2e6; padding: 8px 15px; border-radius: 4px; }
        .summary-item strong { color: #c0392b; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #dee2e6; padding: 6px 10px; text-align: left; }
        th { background: #c0392b; color: #fff; font-size: 11px; text-transform: uppercase; }
        tr:nth-child(even) { background: #f8f9fa; }
        .footer { text-align: center; margin-top: 30px; padding-top: 15px; border-top: 1px solid #ddd; font-size: 10px; color: #888; }
        @media print { body { padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:center; margin-bottom:20px;">
        <button onclick="window.print()" style="padding:10px 25px; background:#c0392b; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:14px;">
            🖨️ Print / Save as PDF
        </button>
        <button onclick="window.close()" style="padding:10px 25px; margin-left:10px; background:#6c757d; color:#fff; border:none; border-radius:4px; cursor:pointer; font-size:14px;">
            Close
        </button>
    </div>

    <div class="report-header">
        <h1><?= APP_FULL_NAME ?></h1>
        <h2><?= sanitize($reportTitle) ?></h2>
        <p>Generated on <?= date('d F Y, h:i A') ?> by <?= sanitize($user['name']) ?></p>
    </div>

    <h3>Blood Group Summary</h3>
    <div class="summary">
        <?php foreach ($bgSummary as $bg): ?>
            <div class="summary-item">
                <strong><?= sanitize($bg['blood_group']) ?></strong>: <?= $bg['count'] ?> donation(s)
            </div>
        <?php endforeach; ?>
        <div class="summary-item">
            <strong>Total</strong>: <?= count($records) ?> record(s)
        </div>
    </div>

    <h3>Donation Records</h3>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Donor Name</th>
                <th>Blood Group</th>
                <th>Dept/Address</th>
                <th>Contact</th>
                <th>Donation Date</th>
                <th>Due Date</th>
                <th>Added By</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($records)): ?>
                <tr><td colspan="8" style="text-align:center;">No records found.</td></tr>
            <?php else: ?>
                <?php foreach ($records as $i => $r): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= sanitize($r['donor_name']) ?></td>
                        <td><?= sanitize($r['blood_group']) ?></td>
                        <td><?= sanitize($r['address_dept']) ?></td>
                        <td><?= sanitize($r['contact']) ?></td>
                        <td><?= formatDate($r['donation_date']) ?></td>
                        <td><?= formatDate($r['due_date']) ?></td>
                        <td><?= sanitize($r['added_by_name']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        <p><?= APP_FULL_NAME ?> &mdash; Confidential Report</p>
    </div>
</body>
</html>
