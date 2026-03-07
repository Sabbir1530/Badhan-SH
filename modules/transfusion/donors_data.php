<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();
$pdo  = getDBConnection();


$page = max(1, (int) ($_GET['page'] ?? 1));


$countStmt = $pdo->query("SELECT COUNT(*) FROM donor_data");
$total = (int) $countStmt->fetchColumn();

$pagination = paginate($total, $page, 15);


$sql = "SELECT d.*, u.name AS uploader_name
        FROM donor_data d
        JOIN users u ON d.uploaded_by = u.id
        ORDER BY d.created_at DESC
        LIMIT :offset, :limit";

$stmt = $pdo->prepare($sql);
$stmt->bindValue('offset', $pagination['offset'], PDO::PARAM_INT);
$stmt->bindValue('limit', $pagination['per_page'], PDO::PARAM_INT);
$stmt->execute();
$donorFiles = $stmt->fetchAll();


$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    $old = [
        'title'     => sanitize($_POST['title'] ?? ''),
        'data_date' => sanitize($_POST['data_date'] ?? ''),
    ];

    
    if (empty($old['title'])) {
        $errors[] = 'Name / Title is required.';
    }
    if (empty($old['data_date'])) {
        $errors[] = 'Date is required.';
    } else {
        $dateObj = DateTime::createFromFormat('Y-m-d', $old['data_date']);
        if (!$dateObj) {
            $errors[] = 'Invalid date format.';
        }
    }

    if (empty($_FILES['donor_pdf']) || $_FILES['donor_pdf']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Please select a PDF file to upload.';
    }

    if (empty($errors)) {
        $upload = handleFileUpload($_FILES['donor_pdf'], 'transfusions');

        if ($upload['success']) {
            $insertStmt = $pdo->prepare(
                "INSERT INTO donor_data (title, data_date, file_name, file_path, file_size, uploaded_by)
                 VALUES (:title, :ddate, :fname, :fpath, :fsize, :uid)"
            );

            try {
                $insertStmt->execute([
                    'title' => $old['title'],
                    'ddate' => $old['data_date'],
                    'fname' => $upload['file_name'],
                    'fpath' => $upload['file_path'],
                    'fsize' => $_FILES['donor_pdf']['size'],
                    'uid'   => $user['id'],
                ]);

                setFlash('success', 'Donor data uploaded successfully.');
                redirect(BASE_URL . '/modules/transfusion/donors_data.php');
            } catch (PDOException $e) {
                error_log('Donor data insert error: ' . $e->getMessage());
                $errors[] = 'Failed to save record. Please try again.';
            }
        } else {
            $errors[] = $upload['error'];
        }
    }
}

$pageTitle = 'Donors Data';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Transfusion Module</h2>
    <div class="page-actions">
        <?php if (canManageTransfusion()): ?>
            <a href="<?= BASE_URL ?>/modules/transfusion/add.php" class="btn btn-primary">+ Add Transfusion</a>
        <?php endif; ?>
    </div>
</div>

<!-- Tab Navigation -->
<nav class="tab-nav">
    <a href="<?= BASE_URL ?>/modules/transfusion/index.php" class="tab-link">🩸 Transfusion Records</a>
    <a href="<?= BASE_URL ?>/modules/transfusion/donors_data.php" class="tab-link active">📋 Donors Data</a>
</nav>

<!-- Upload Form -->
<div class="card mb-4">
    <div class="card-header"><h3>Upload Donor Data</h3></div>
    <div class="card-body">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= sanitize($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form-standard">
            <?= csrfField() ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="title">Name / Title <span class="required">*</span></label>
                    <input type="text" id="title" name="title"
                           value="<?= $old['title'] ?? '' ?>" placeholder="e.g. Donor Info - January 2026" required>
                </div>
                <div class="form-group">
                    <label for="data_date">Date <span class="required">*</span></label>
                    <input type="date" id="data_date" name="data_date"
                           value="<?= $old['data_date'] ?? date('Y-m-d') ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="donor_pdf">PDF File <span class="required">*</span></label>
                    <input type="file" id="donor_pdf" name="donor_pdf" accept=".pdf" required>
                    <small class="form-hint">Maximum 5 MB, PDF only</small>
                </div>
                <div class="form-group" style="display:flex; align-items:flex-end;">
                    <button type="submit" class="btn btn-primary">📤 Upload</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Donors Data List -->
<div class="card">
    <div class="card-header">
        <h3>Uploaded Donor Data</h3>
        <span class="text-muted" style="font-size:0.85rem;"><?= $total ?> record(s)</span>
    </div>
    <div class="card-body">
        <?php if (empty($donorFiles)): ?>
            <p class="text-muted text-center">No donor data uploaded yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Name / Title</th>
                            <th>Date</th>
                            <th>File Size</th>
                            <th>Uploaded By</th>
                            <th>Uploaded At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($donorFiles as $i => $f): ?>
                            <tr>
                                <td><?= $pagination['offset'] + $i + 1 ?></td>
                                <td><strong><?= sanitize($f['title']) ?></strong></td>
                                <td><?= formatDate($f['data_date']) ?></td>
                                <td><?= round($f['file_size'] / 1024, 1) ?> KB</td>
                                <td><?= sanitize($f['uploader_name']) ?></td>
                                <td><?= formatDate($f['created_at'], 'd M Y H:i') ?></td>
                                <td class="actions">
                                    <?php if (canDownloadDonorData()): ?>
                                        <a href="<?= BASE_URL ?>/modules/transfusion/download.php?did=<?= $f['id'] ?>"
                                           class="btn btn-xs btn-primary" title="Download PDF">⬇ Download</a>
                                    <?php else: ?>
                                        <span class="status-badge status-normal">📄 View Only</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?= renderPagination($pagination, BASE_URL . '/modules/transfusion/donors_data.php') ?>
        <?php endif; ?>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
