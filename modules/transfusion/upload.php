<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();
requireRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_IES]);

$pdo = getDBConnection();
$transfusionId = (int) ($_GET['id'] ?? 0);

if ($transfusionId <= 0) {
    setFlash('error', 'Invalid transfusion ID.');
    redirect(BASE_URL . '/modules/transfusion/index.php');
}


$stmt = $pdo->prepare("SELECT * FROM transfusions WHERE id = :id");
$stmt->execute(['id' => $transfusionId]);
$transfusion = $stmt->fetch();

if (!$transfusion) {
    setFlash('error', 'Transfusion record not found.');
    redirect(BASE_URL . '/modules/transfusion/index.php');
}


$fileStmt = $pdo->prepare("SELECT * FROM transfusion_files WHERE transfusion_id = :tid ORDER BY created_at DESC");
$fileStmt->execute(['tid' => $transfusionId]);
$existingFiles = $fileStmt->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    if (empty($_FILES['donor_pdf']) || $_FILES['donor_pdf']['error'] === UPLOAD_ERR_NO_FILE) {
        $errors[] = 'Please select a PDF file to upload.';
    } else {
        $upload = handleFileUpload($_FILES['donor_pdf'], 'transfusions');

        if ($upload['success']) {
            $stmt = $pdo->prepare(
                "INSERT INTO transfusion_files (transfusion_id, file_name, file_path, file_size, uploaded_by)
                 VALUES (:tid, :fname, :fpath, :fsize, :uid)"
            );
            $stmt->execute([
                'tid'   => $transfusionId,
                'fname' => $upload['file_name'],
                'fpath' => $upload['file_path'],
                'fsize' => $_FILES['donor_pdf']['size'],
                'uid'   => $user['id'],
            ]);

            setFlash('success', 'PDF uploaded successfully.');
            redirect(BASE_URL . '/modules/transfusion/upload.php?id=' . $transfusionId);
        } else {
            $errors[] = $upload['error'];
        }
    }
}

$pageTitle = 'Upload Donor PDF';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Upload Donor PDF</h2>
    <a href="<?= BASE_URL ?>/modules/transfusion/index.php" class="btn btn-outline">← Back to List</a>
</div>

<div class="card mb-4">
    <div class="card-header"><h3>Donor: <?= sanitize($transfusion['donor_name']) ?> (<?= sanitize($transfusion['blood_group']) ?>)</h3></div>
    <div class="card-body">
        <p><strong>Donation Date:</strong> <?= formatDate($transfusion['donation_date']) ?></p>
        <p><strong>Due Date:</strong> <?= formatDate($transfusion['due_date']) ?></p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= sanitize($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form-standard mt-3">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="donor_pdf">Select PDF File</label>
                <input type="file" id="donor_pdf" name="donor_pdf" accept=".pdf" required>
                <small class="form-hint">Maximum 5 MB, PDF only</small>
            </div>

            <button type="submit" class="btn btn-primary">Upload PDF</button>
        </form>
    </div>
</div>

<?php if (!empty($existingFiles)): ?>
<div class="card">
    <div class="card-header"><h3>Uploaded Files</h3></div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>File</th>
                        <th>Size</th>
                        <th>Uploaded</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($existingFiles as $f): ?>
                        <tr>
                            <td><?= sanitize($f['file_name']) ?></td>
                            <td><?= round($f['file_size'] / 1024, 1) ?> KB</td>
                            <td><?= formatDate($f['created_at'], 'd M Y H:i') ?></td>
                            <td>
                                <?php if (canDownloadTransfusionPDF()): ?>
                                    <a href="<?= BASE_URL ?>/modules/transfusion/download.php?fid=<?= $f['id'] ?>"
                                       class="btn btn-xs btn-primary">Download</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include BASE_PATH . '/includes/footer.php'; ?>
