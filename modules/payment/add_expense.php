<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();


$pdo    = getDBConnection();
$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    $old = [
        'expense_date' => sanitize($_POST['expense_date'] ?? ''),
        'name'         => sanitize($_POST['name'] ?? ''),
        'purpose'      => sanitize($_POST['purpose'] ?? ''),
        'amount'       => sanitize($_POST['amount'] ?? ''),
    ];

    if (empty($old['expense_date'])) {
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
            "INSERT INTO expenses (expense_date, name, purpose, amount, submitted_by)
             VALUES (:edate, :name, :purpose, :amount, :uid)"
        );

        try {
            $stmt->execute([
                'edate'   => $old['expense_date'],
                'name'    => $old['name'],
                'purpose' => $old['purpose'],
                'amount'  => (float) $old['amount'],
                'uid'     => $user['id'],
            ]);

            
            $admins = $pdo->query("SELECT id FROM users WHERE role_id IN (1, 2) AND is_active = 1")->fetchAll();
            foreach ($admins as $admin) {
                createNotification(
                    $pdo,
                    $admin['id'],
                    'New Expense Submitted',
                    $user['name'] . ' submitted an expense of ৳' . number_format((float)$old['amount'], 2) . ' for "' . $old['purpose'] . '".',
                    BASE_URL . '/modules/payment/expenses.php?status=Pending'
                );
            }

            setFlash('success', 'Expense submitted successfully. Awaiting verification.');
            redirect(BASE_URL . '/modules/payment/expenses.php');
        } catch (PDOException $e) {
            error_log('Expense insert error: ' . $e->getMessage());
            $errors[] = 'Failed to add expense. Please try again.';
        }
    }
}

$pageTitle = 'Add Expense';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Add Expense</h2>
    <a href="<?= BASE_URL ?>/modules/payment/expenses.php" class="btn btn-outline">← Back to Expenses</a>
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
                    <label for="expense_date">Date <span class="required">*</span></label>
                    <input type="date" id="expense_date" name="expense_date"
                           value="<?= $old['expense_date'] ?? date('Y-m-d') ?>" required>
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
                       value="<?= $old['name'] ?? '' ?>" placeholder="Person / Entity name" required>
            </div>

            <div class="form-group">
                <label for="purpose">Purpose <span class="required">*</span></label>
                <textarea id="purpose" name="purpose" rows="3" placeholder="Describe the expense purpose" required><?= $old['purpose'] ?? '' ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Submit Expense</button>
                <a href="<?= BASE_URL ?>/modules/payment/expenses.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
