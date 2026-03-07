<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();
$pdo  = getDBConnection();


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    enforceCSRF();

    $action = $_POST['action'];
    $reqId  = (int) ($_POST['requisition_id'] ?? 0);

    if ($action === 'update_status' && canUpdateRequisition() && $reqId > 0) {
        $newStatus = sanitize($_POST['new_status'] ?? '');
        $validStatuses = [REQ_STATUS_OPEN, REQ_STATUS_IN_PROGRESS, REQ_STATUS_FULFILLED, REQ_STATUS_CANCELLED];

        if (in_array($newStatus, $validStatuses, true)) {
            $stmt = $pdo->prepare("UPDATE requisitions SET status = :status WHERE id = :id");
            $stmt->execute(['status' => $newStatus, 'id' => $reqId]);
            setFlash('success', 'Requisition status updated.');
        }
    } elseif ($action === 'interested' && $reqId > 0) {
        
        try {
            $stmt = $pdo->prepare(
                "INSERT IGNORE INTO interested_donors (requisition_id, user_id) VALUES (:rid, :uid)"
            );
            $stmt->execute(['rid' => $reqId, 'uid' => $user['id']]);
            setFlash('success', 'You have been marked as interested!');
        } catch (PDOException $e) {
            setFlash('info', 'You are already marked as interested.');
        }
    }

    redirect(BASE_URL . '/modules/requisition/index.php');
}


$page = max(1, (int) ($_GET['page'] ?? 1));
$filterStatus = sanitize($_GET['status'] ?? '');

$where  = [];
$params = [];

if ($filterStatus) {
    $where[]  = "r.status = :status";
    $params['status'] = $filterStatus;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM requisitions r {$whereSQL}");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$pagination = paginate($total, $page, 15);

$sql = "SELECT r.*, u.name AS created_by_name,
               (SELECT COUNT(*) FROM interested_donors id2 WHERE id2.requisition_id = r.id) AS interest_count,
               (SELECT COUNT(*) FROM interested_donors id3 WHERE id3.requisition_id = r.id AND id3.user_id = :current_user) AS user_interested
        FROM requisitions r
        JOIN users u ON r.created_by = u.id
        {$whereSQL}
        ORDER BY
            CASE r.status
                WHEN 'Open' THEN 1
                WHEN 'In Progress' THEN 2
                WHEN 'Fulfilled' THEN 3
                WHEN 'Cancelled' THEN 4
            END,
            r.time_of_need ASC
        LIMIT :offset, :limit";

$stmt = $pdo->prepare($sql);
$stmt->bindValue('current_user', $user['id'], PDO::PARAM_INT);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue('offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->bindValue('limit', $pagination['per_page'], PDO::PARAM_INT);
$stmt->execute();
$requisitions = $stmt->fetchAll();

$pageTitle = 'Requisitions';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Blood Requisitions</h2>
    <a href="<?= BASE_URL ?>/modules/requisition/create.php" class="btn btn-primary">+ Create Requisition</a>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="filter-form">
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="">All</option>
                    <option value="Open" <?= $filterStatus === 'Open' ? 'selected' : '' ?>>Open</option>
                    <option value="In Progress" <?= $filterStatus === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                    <option value="Fulfilled" <?= $filterStatus === 'Fulfilled' ? 'selected' : '' ?>>Fulfilled</option>
                    <option value="Cancelled" <?= $filterStatus === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Filter</button>
            <a href="<?= BASE_URL ?>/modules/requisition/index.php" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<!-- Requisition List -->
<div class="requisition-list">
    <?php if (empty($requisitions)): ?>
        <div class="card"><div class="card-body"><p class="text-muted text-center">No requisitions found.</p></div></div>
    <?php else: ?>
        <?php foreach ($requisitions as $req): ?>
            <div class="card mb-3 requisition-card req-<?= strtolower(str_replace(' ', '-', $req['status'])) ?>">
                <div class="card-body">
                    <div class="req-header">
                        <div>
                            <h4><?= sanitize($req['patient_name']) ?>
                                <span class="blood-badge large"><?= sanitize($req['blood_group']) ?></span>
                            </h4>
                            <p class="text-muted">
                                Age: <?= (int) $req['age'] ?> |
                                <?= (int) $req['unit'] ?> unit(s) — <?= sanitize($req['component']) ?>
                            </p>
                        </div>
                        <span class="status-badge status-<?= strtolower(str_replace(' ', '-', $req['status'])) ?>">
                            <?= sanitize($req['status']) ?>
                        </span>
                    </div>

                    <div class="req-details">
                        <div><strong>Hospital:</strong> <?= sanitize($req['hospital']) ?></div>
                        <div><strong>Problem:</strong> <?= sanitize($req['problem']) ?></div>
                        <div><strong>Time of Need:</strong> <?= formatDate($req['time_of_need'], 'd M Y, h:i A') ?></div>
                        <div><strong>Attendant:</strong> <?= sanitize($req['attendant_name']) ?> (<?= sanitize($req['contact']) ?>)</div>
                        <div><strong>Created by:</strong> <?= sanitize($req['created_by_name']) ?></div>
                    </div>

                    <div class="req-footer">
                        <div class="interest-info">
                            <?php if (canSeeInterestedDonors()): ?>
                                <span>👥 <?= (int) $req['interest_count'] ?> interested donor(s)</span>
                            <?php endif; ?>
                            <?php if ($req['status'] === 'Open' || $req['status'] === 'In Progress'): ?>
                                <?php if ($req['user_interested'] > 0): ?>
                                    <span class="badge badge-success">✓ You're interested</span>
                                <?php else: ?>
                                    <form method="POST" class="inline-form">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="requisition_id" value="<?= $req['id'] ?>">
                                        <input type="hidden" name="action" value="interested">
                                        <button type="submit" class="btn btn-xs btn-success">🤝 I'm Interested</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <?php if (canUpdateRequisition()): ?>
                            <form method="POST" class="inline-form status-form">
                                <?= csrfField() ?>
                                <input type="hidden" name="requisition_id" value="<?= $req['id'] ?>">
                                <input type="hidden" name="action" value="update_status">
                                <select name="new_status" class="select-sm">
                                    <?php foreach ([REQ_STATUS_OPEN, REQ_STATUS_IN_PROGRESS, REQ_STATUS_FULFILLED, REQ_STATUS_CANCELLED] as $s): ?>
                                        <option value="<?= $s ?>" <?= $req['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-xs btn-primary">Update</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

        <?= renderPagination($pagination, BASE_URL . '/modules/requisition/index.php?' . http_build_query(array_filter(['status' => $filterStatus]))) ?>
    <?php endif; ?>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
