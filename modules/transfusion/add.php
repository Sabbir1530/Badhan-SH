<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();
requireRole([ROLE_PRESIDENT, ROLE_GENERAL_SECRETARY, ROLE_TREASURER, ROLE_IES, ROLE_MEMBER]);

$pdo    = getDBConnection();
$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    $old = [
        'donor_name'    => sanitize($_POST['donor_name'] ?? ''),
        'blood_group'   => sanitize($_POST['blood_group'] ?? ''),
        'address_dept'  => sanitize($_POST['address_dept'] ?? ''),
        'contact'       => sanitize($_POST['contact'] ?? ''),
        'donation_date' => sanitize($_POST['donation_date'] ?? ''),
    ];

    
    if (empty($old['donor_name'])) {
        $errors[] = 'Donor name is required.';
    }
    if (!isValidBloodGroup($old['blood_group'])) {
        $errors[] = 'Please select a valid blood group.';
    }
    if (empty($old['address_dept'])) {
        $errors[] = 'Address / Department is required.';
    }
    if (empty($old['contact'])) {
        $errors[] = 'Contact number is required.';
    }
    if (empty($old['donation_date'])) {
        $errors[] = 'Donation date is required.';
    } else {
        
        $dateObj = DateTime::createFromFormat('Y-m-d', $old['donation_date']);
        if (!$dateObj) {
            $errors[] = 'Invalid date format.';
        }
    }

    if (empty($errors)) {
        $dueDate = calculateDueDate($old['donation_date']);

        $stmt = $pdo->prepare(
            "INSERT INTO transfusions (donor_name, blood_group, address_dept, contact, donation_date, due_date, added_by)
             VALUES (:name, :blood, :addr, :contact, :ddate, :duedate, :uid)"
        );

        try {
            $stmt->execute([
                'name'    => $old['donor_name'],
                'blood'   => $old['blood_group'],
                'addr'    => $old['address_dept'],
                'contact' => $old['contact'],
                'ddate'   => $old['donation_date'],
                'duedate' => $dueDate,
                'uid'     => $user['id'],
            ]);

            $transfusionId = $pdo->lastInsertId();

            setFlash('success', 'Transfusion record added successfully. Due date: ' . formatDate($dueDate));
            redirect(BASE_URL . '/modules/transfusion/index.php');
        } catch (PDOException $e) {
            error_log('Transfusion insert error: ' . $e->getMessage());
            $errors[] = 'Failed to add record. Please try again.';
        }
    }
}

$pageTitle = 'Add Transfusion';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Add Transfusion Record</h2>
    <a href="<?= BASE_URL ?>/modules/transfusion/index.php" class="btn btn-outline">← Back to List</a>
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

        <form method="POST" action="" class="form-standard">
            <?= csrfField() ?>

            <div class="form-row">
                <div class="form-group">
                    <label for="donor_name">Donor Name <span class="required">*</span></label>
                    <input type="text" id="donor_name" name="donor_name"
                           value="<?= $old['donor_name'] ?? '' ?>" required>
                </div>
                <div class="form-group">
                    <label for="blood_group">Blood Group <span class="required">*</span></label>
                    <select id="blood_group" name="blood_group" required>
                        <option value="">Select</option>
                        <?php foreach (BLOOD_GROUPS as $bg): ?>
                            <option value="<?= $bg ?>" <?= (($old['blood_group'] ?? '') === $bg) ? 'selected' : '' ?>>
                                <?= $bg ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="address_dept">Address / Department <span class="required">*</span></label>
                    <input type="text" id="address_dept" name="address_dept"
                           value="<?= $old['address_dept'] ?? '' ?>" required>
                </div>
                <div class="form-group">
                    <label for="contact">Contact Number <span class="required">*</span></label>
                    <input type="tel" id="contact" name="contact"
                           value="<?= $old['contact'] ?? '' ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="donation_date">Date of Donation <span class="required">*</span></label>
                    <input type="date" id="donation_date" name="donation_date"
                           value="<?= $old['donation_date'] ?? date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Due Date (Auto-calculated)</label>
                    <input type="text" id="due_date_display" readonly
                           class="input-readonly" placeholder="Will be calculated after save">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Transfusion</button>
                <a href="<?= BASE_URL ?>/modules/transfusion/index.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('donation_date').addEventListener('change', function() {
    if (this.value) {
        const d = new Date(this.value);
        d.setMonth(d.getMonth() + <?= DONATION_INTERVAL_MONTHS ?>);
        document.getElementById('due_date_display').value = d.toLocaleDateString('en-GB', {
            day: '2-digit', month: 'short', year: 'numeric'
        });
    }
});
// Trigger on load
document.getElementById('donation_date').dispatchEvent(new Event('change'));
</script>

<?php include BASE_PATH . '/includes/footer.php'; ?>
