<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();
requireRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER]);

$pdo    = getDBConnection();
$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    $old = [
        'earning_date' => sanitize($_POST['earning_date'] ?? ''),
        'name'         => sanitize($_POST['name'] ?? ''),
        'purpose'      => sanitize($_POST['purpose'] ?? ''),
        'amount'       => sanitize($_POST['amount'] ?? ''),
    ];

    if (empty($old['earning_date'])) {
        $errors[] = 'Date is required.';
    }
    if (empty($old['name'])) {
        $errors[] = 'Name is required.';
    }
    if (empty($old['purpose'])) {
        $errors[] = 'Purpose is required.';
    }
    if (!is_numeric($old['amount']) || (float) $old['amount'] <= 0) {
        $errors[] = 'Please enter a valid amount greater than 0.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "INSERT INTO earnings (earning_date, name, purpose, amount, added_by)
             VALUES (:edate, :name, :purpose, :amount, :uid)"
        );

        try {
            $stmt->execute([
                'edate'   => $old['earning_date'],
                'name'    => $old['name'],
                'purpose' => $old['purpose'],
                'amount'  => (float) $old['amount'],
                'uid'     => $user['id'],
            ]);

            setFlash('success', 'Earning record added successfully.');
            redirect(BASE_URL . '/modules/payment/earnings.php');
        } catch (PDOException $e) {
            error_log('Earning insert error: ' . $e->getMessage());
            $errors[] = 'Failed to add earning. Please try again.';
        }
    }
}

$pageTitle = 'Add Earning';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Add Earning</h2>
    <a href="<?= BASE_URL ?>/modules/payment/earnings.php" class="btn btn-outline">← Back to Earnings</a>
</div>

<div class="card">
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

        <form method="POST" class="form-standard">
            <?= csrfField() ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="earning_date">Date <span class="required">*</span></label>
                    <input type="date" id="earning_date" name="earning_date"
                           value="<?= $old['earning_date'] ?? date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label for="amount">Amount (৳) <span class="required">*</span></label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0.01"
                           value="<?= $old['amount'] ?? '' ?>" placeholder="0.00" required>
                </div>
            </div>

            <div class="form-group">
                <label for="name">Name <span class="required">*</span></label>
                <input type="text" id="name" name="name"
                       value="<?= $old['name'] ?? '' ?>" placeholder="Source / Person name" required>
            </div>

            <div class="form-group">
                <label for="purpose">Purpose <span class="required">*</span></label>
                <textarea id="purpose" name="purpose" rows="3" placeholder="Describe the earning purpose" required><?= $old['purpose'] ?? '' ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Add Earning</button>
                <a href="<?= BASE_URL ?>/modules/payment/earnings.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
