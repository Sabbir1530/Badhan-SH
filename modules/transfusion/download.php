<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();

$pdo = getDBConnection();


$donorDataId = (int) ($_GET['did'] ?? 0);

$fileId = (int) ($_GET['fid'] ?? 0);

$transfusionId = (int) ($_GET['tid'] ?? 0);

if ($donorDataId > 0) {
    
    if (!canDownloadDonorData()) {
        setFlash('error', 'You do not have permission to download donor data.');
        redirect(BASE_URL . '/modules/transfusion/donors_data.php');
    }
    $stmt = $pdo->prepare("SELECT * FROM donor_data WHERE id = :id");
    $stmt->execute(['id' => $donorDataId]);
} elseif ($fileId > 0) {
    requireRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_IES]);
    $stmt = $pdo->prepare("SELECT * FROM transfusion_files WHERE id = :id");
    $stmt->execute(['id' => $fileId]);
} elseif ($transfusionId > 0) {
    requireRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_IES]);
    $stmt = $pdo->prepare(
        "SELECT * FROM transfusion_files WHERE transfusion_id = :tid ORDER BY created_at DESC LIMIT 1"
    );
    $stmt->execute(['tid' => $transfusionId]);
} else {
    setFlash('error', 'Invalid request.');
    redirect(BASE_URL . '/modules/transfusion/index.php');
}

$file = $stmt->fetch();

if (!$file) {
    setFlash('error', 'No PDF file found for this record.');
    redirect(BASE_URL . '/modules/transfusion/index.php');
}

$filePath = UPLOAD_DIR . $file['file_path'];

if (!file_exists($filePath)) {
    setFlash('error', 'File not found on server.');
    redirect(BASE_URL . '/modules/transfusion/index.php');
}


header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . basename($file['file_name']) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

readfile($filePath);
exit;
