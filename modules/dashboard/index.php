<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();
$pdo  = getDBConnection();
$roleId = (int) $_SESSION['role_id'];


$stats = [];

if (canSeeFinancialStats()) {
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM transfusions");
    $stats['total_transfusions'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE status = 'Paid'");
    $stats['total_expense'] = (float) $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM earnings");
    $stats['total_earning'] = (float) $stmt->fetchColumn();

    $stats['balance'] = $stats['total_earning'] - $stats['total_expense'];

    $stmt = $pdo->query("SELECT COUNT(*) FROM requisitions WHERE status IN ('Open','In Progress')");
    $stats['open_requisitions'] = (int) $stmt->fetchColumn();

} elseif (hasRole(ROLE_IES)) {
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM requisitions WHERE status IN ('Open','In Progress')");
    $stats['open_requisitions'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM transfusions");
    $stats['total_transfusions'] = (int) $stmt->fetchColumn();

} else {
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM requisitions WHERE created_by = :uid AND status IN ('Open','In Progress')");
    $stmt->execute([':uid' => $user['id']]);
    $stats['my_requisitions'] = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE submitted_by = :uid");
    $stmt->execute([':uid' => $user['id']]);
    $stats['my_expenses'] = (int) $stmt->fetchColumn();
}


$stmt = $pdo->query(
    "SELECT t.*, DATEDIFF(t.due_date, CURDATE()) AS days_until_due
     FROM transfusions t
     WHERE t.due_date >= CURDATE()
     ORDER BY t.due_date ASC
     LIMIT 12"
);
$upcomingDonors = $stmt->fetchAll();


if (hasRole(ROLE_MEMBER)) {
    
    $stmt = $pdo->prepare(
        "SELECT r.*, u.name AS created_by_name
         FROM requisitions r
         JOIN users u ON r.created_by = u.id
         WHERE r.status IN ('Open','In Progress') AND r.created_by = :uid
         ORDER BY r.time_of_need ASC
         LIMIT 5"
    );
    $stmt->execute([':uid' => $user['id']]);
} else {
    $stmt = $pdo->query(
        "SELECT r.*, u.name AS created_by_name
         FROM requisitions r
         JOIN users u ON r.created_by = u.id
         WHERE r.status IN ('Open','In Progress')
         ORDER BY r.time_of_need ASC
         LIMIT 5"
    );
}
$recentRequisitions = $stmt->fetchAll();

$pageTitle = 'Dashboard';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Dashboard</h2>
    <p class="text-muted">Welcome, <?= sanitize($user['name']) ?> — <?= getRoleDisplayName($user['role_name']) ?></p>
</div>

<!-- Statistics Cards -->
<div class="stats-grid">
    <?php if (canSeeFinancialStats()): ?>
        <!-- President / GS / Treasurer — all 5 cards -->
        <div class="stat-card stat-requisition">
            <div class="stat-icon">🏥</div>
            <div class="stat-info">
                <span class="stat-value"><?= $stats['open_requisitions'] ?></span>
                <span class="stat-label">Open Requisitions</span>
            </div>
        </div>
        <div class="stat-card stat-blood">
            <div class="stat-icon">🩸</div>
            <div class="stat-info">
                <span class="stat-value"><?= $stats['total_transfusions'] ?></span>
                <span class="stat-label">Total Transfusions</span>
            </div>
        </div>
        <div class="stat-card stat-expense">
            <div class="stat-icon">💸</div>
            <div class="stat-info">
                <span class="stat-value">৳<?= number_format($stats['total_expense'], 2) ?></span>
                <span class="stat-label">Total Expense</span>
            </div>
        </div>
        <div class="stat-card stat-earning">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <span class="stat-value">৳<?= number_format($stats['total_earning'], 2) ?></span>
                <span class="stat-label">Total Earning</span>
            </div>
        </div>
        <div class="stat-card stat-balance">
            <div class="stat-icon">📊</div>
            <div class="stat-info">
                <span class="stat-value">৳<?= number_format($stats['balance'], 2) ?></span>
                <span class="stat-label">Balance</span>
            </div>
        </div>

    <?php elseif (hasRole(ROLE_IES)): ?>
        <!-- IES — only Requisition + Transfusion -->
        <div class="stat-card stat-requisition">
            <div class="stat-icon">🏥</div>
            <div class="stat-info">
                <span class="stat-value"><?= $stats['open_requisitions'] ?></span>
                <span class="stat-label">Total Requisitions</span>
            </div>
        </div>
        <div class="stat-card stat-blood">
            <div class="stat-icon">🩸</div>
            <div class="stat-info">
                <span class="stat-value"><?= $stats['total_transfusions'] ?></span>
                <span class="stat-label">Total Transfusions</span>
            </div>
        </div>

    <?php else: ?>
        <!-- Member — only own counts -->
        <div class="stat-card stat-requisition">
            <div class="stat-icon">🏥</div>
            <div class="stat-info">
                <span class="stat-value"><?= $stats['my_requisitions'] ?></span>
                <span class="stat-label">My Open Requisitions</span>
            </div>
        </div>
        <div class="stat-card stat-expense">
            <div class="stat-icon">💸</div>
            <div class="stat-info">
                <span class="stat-value"><?= $stats['my_expenses'] ?></span>
                <span class="stat-label">My Expense Submissions</span>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Blood Donation Information -->
<div class="card mt-4">
    <div class="card-header">
        <h3>🩸 Blood Donation Information</h3>
    </div>
    <div class="card-body">
        <div class="donation-info-grid">
            <div class="donation-info-card">
                <h4>🔴 Whole Blood</h4>
                <ul>
                    <li><strong>Volume:</strong> ~450 mL per donation</li>
                    <li><strong>Donation Interval:</strong> Every 90–120 days</li>
                    <li><strong>Duration:</strong> ~10–15 minutes</li>
                    <li><strong>Use:</strong> Trauma, surgery, anemia patients</li>
                </ul>
            </div>
            <div class="donation-info-card">
                <h4>🟡 Platelets (Apheresis)</h4>
                <ul>
                    <li><strong>Volume:</strong> ~200–400 mL</li>
                    <li><strong>Donation Interval:</strong> Every 7 days (max 24/year)</li>
                    <li><strong>Duration:</strong> ~1–2 hours</li>
                    <li><strong>Use:</strong> Cancer patients, organ transplants</li>
                </ul>
            </div>
            <div class="donation-info-card">
                <h4>🟢 Plasma</h4>
                <ul>
                    <li><strong>Volume:</strong> ~500–800 mL</li>
                    <li><strong>Donation Interval:</strong> Every 28 days</li>
                    <li><strong>Duration:</strong> ~45 minutes</li>
                    <li><strong>Use:</strong> Burn victims, clotting disorders</li>
                </ul>
            </div>
            <div class="donation-info-card">
                <h4>🔵 Red Cell Concentrate (RCC)</h4>
                <ul>
                    <li><strong>Volume:</strong> ~250–300 mL</li>
                    <li><strong>Donation Interval:</strong> Every 112 days</li>
                    <li><strong>Duration:</strong> ~30 minutes (double red cell)</li>
                    <li><strong>Use:</strong> Severe anemia, sickle cell disease</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Upcoming Donor Due Dates -->
<div class="card mt-4">
    <div class="card-header">
        <h3>Upcoming Donor Due Dates</h3>
        <?php if (canManageTransfusion()): ?>
            <a href="<?= BASE_URL ?>/modules/transfusion/add.php" class="btn btn-sm btn-primary">+ Add Transfusion</a>
        <?php endif; ?>
    </div>
    <div class="card-body">
        <?php if (empty($upcomingDonors)): ?>
            <p class="text-muted text-center">No upcoming donor due dates.</p>
        <?php else: ?>
            <div class="donor-cards-grid">
                <?php foreach ($upcomingDonors as $donor): ?>
                    <?php
                    $daysLeft = (int) $donor['days_until_due'];
                    $urgency = $daysLeft <= 7 ? 'urgent' : ($daysLeft <= 30 ? 'soon' : 'normal');
                    ?>
                    <div class="donor-card donor-<?= $urgency ?>">
                        <div class="donor-blood-group"><?= sanitize($donor['blood_group']) ?></div>
                        <div class="donor-info">
                            <h4><?= sanitize($donor['donor_name']) ?></h4>
                            <p class="donor-dept"><?= sanitize($donor['address_dept']) ?></p>
                            <p class="donor-contact"><?= sanitize($donor['contact']) ?></p>
                        </div>
                        <div class="donor-dates">
                            <small>Donated: <?= formatDate($donor['donation_date']) ?></small>
                            <strong class="due-date">Due: <?= formatDate($donor['due_date']) ?></strong>
                            <span class="days-badge badge-<?= $urgency ?>">
                                <?= $daysLeft === 0 ? 'Today' : $daysLeft . ' days left' ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Requisitions -->
<div class="card mt-4">
    <div class="card-header">
        <h3>Active Requisitions</h3>
        <a href="<?= BASE_URL ?>/modules/requisition/index.php" class="btn btn-sm btn-outline">View All</a>
    </div>
    <div class="card-body">
        <?php if (empty($recentRequisitions)): ?>
            <p class="text-muted text-center">No active requisitions.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Patient</th>
                            <th>Blood Group</th>
                            <th>Hospital</th>
                            <th>Time of Need</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentRequisitions as $req): ?>
                            <tr>
                                <td><?= sanitize($req['patient_name']) ?></td>
                                <td><span class="blood-badge"><?= sanitize($req['blood_group']) ?></span></td>
                                <td><?= sanitize($req['hospital']) ?></td>
                                <td><?= formatDate($req['time_of_need'], 'd M Y, h:i A') ?></td>
                                <td><span class="status-badge status-<?= strtolower(str_replace(' ', '-', $req['status'])) ?>"><?= sanitize($req['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
