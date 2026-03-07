<?php

require_once __DIR__ . '/../../config/app.php';

$user   = requireAuth();
$pdo    = getDBConnection();
$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    enforceCSRF();

    $old = [
        'patient_name'   => sanitize($_POST['patient_name'] ?? ''),
        'age'            => (int) ($_POST['age'] ?? 0),
        'blood_group'    => sanitize($_POST['blood_group'] ?? ''),
        'unit'           => (int) ($_POST['unit'] ?? 1),
        'component'      => sanitize($_POST['component'] ?? ''),
        'hospital'       => sanitize($_POST['hospital'] ?? ''),
        'problem'        => sanitize($_POST['problem'] ?? ''),
        'time_of_need'   => sanitize($_POST['time_of_need'] ?? ''),
        'attendant_name' => sanitize($_POST['attendant_name'] ?? ''),
        'contact'        => sanitize($_POST['contact'] ?? ''),
    ];

    
    if (empty($old['patient_name']))   $errors[] = 'Patient name is required.';
    if ($old['age'] < 1 || $old['age'] > 150) $errors[] = 'Please enter a valid age.';
    if (!isValidBloodGroup($old['blood_group'])) $errors[] = 'Please select a valid blood group.';
    if ($old['unit'] < 1)              $errors[] = 'Unit must be at least 1.';
    if (empty($old['component']))      $errors[] = 'Component is required.';
    if (empty($old['hospital']))       $errors[] = 'Hospital name is required.';
    if (empty($old['problem']))        $errors[] = 'Problem description is required.';
    if (empty($old['time_of_need']))   $errors[] = 'Time of need is required.';
    if (empty($old['attendant_name'])) $errors[] = 'Attendant name is required.';
    if (empty($old['contact']))        $errors[] = 'Contact number is required.';

    if (empty($errors)) {
        $stmt = $pdo->prepare(
            "INSERT INTO requisitions
             (patient_name, age, blood_group, unit, component, hospital, problem, time_of_need, attendant_name, contact, created_by)
             VALUES (:pname, :age, :blood, :unit, :comp, :hosp, :prob, :ton, :att, :contact, :uid)"
        );

        try {
            $stmt->execute([
                'pname'   => $old['patient_name'],
                'age'     => $old['age'],
                'blood'   => $old['blood_group'],
                'unit'    => $old['unit'],
                'comp'    => $old['component'],
                'hosp'    => $old['hospital'],
                'prob'    => $old['problem'],
                'ton'     => $old['time_of_need'],
                'att'     => $old['attendant_name'],
                'contact' => $old['contact'],
                'uid'     => $user['id'],
            ]);

            
            $allUsers = $pdo->query("SELECT id FROM users WHERE is_active = 1 AND id != " . (int)$user['id'])->fetchAll();
            foreach ($allUsers as $u) {
                createNotification(
                    $pdo,
                    $u['id'],
                    'New Blood Requisition',
                    'Blood needed: ' . $old['blood_group'] . ' (' . $old['unit'] . ' unit) for ' . $old['patient_name'] . ' at ' . $old['hospital'],
                    BASE_URL . '/modules/requisition/index.php'
                );
            }

            setFlash('success', 'Requisition created successfully.');
            redirect(BASE_URL . '/modules/requisition/index.php');
        } catch (PDOException $e) {
            error_log('Requisition insert error: ' . $e->getMessage());
            $errors[] = 'Failed to create requisition. Please try again.';
        }
    }
}

$pageTitle = 'Create Requisition';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Create Blood Requisition</h2>
    <a href="<?= BASE_URL ?>/modules/requisition/index.php" class="btn btn-outline">← Back to List</a>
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

            <fieldset>
                <legend>Patient Information</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="patient_name">Patient Name <span class="required">*</span></label>
                        <input type="text" id="patient_name" name="patient_name"
                               value="<?= $old['patient_name'] ?? '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="age">Age <span class="required">*</span></label>
                        <input type="number" id="age" name="age" min="1" max="150"
                               value="<?= $old['age'] ?? '' ?>" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="blood_group">Blood Group <span class="required">*</span></label>
                        <select id="blood_group" name="blood_group" required>
                            <option value="">Select</option>
                            <?php foreach (BLOOD_GROUPS as $bg): ?>
                                <option value="<?= $bg ?>" <?= (($old['blood_group'] ?? '') === $bg) ? 'selected' : '' ?>><?= $bg ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="unit">Unit(s) <span class="required">*</span></label>
                        <input type="number" id="unit" name="unit" min="1"
                               value="<?= $old['unit'] ?? 1 ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="component">Component <span class="required">*</span></label>
                        <select id="component" name="component" required>
                            <option value="">Select</option>
                            <option value="Whole Blood" <?= (($old['component'] ?? '') === 'Whole Blood') ? 'selected' : '' ?>>Whole Blood</option>
                            <option value="Packed RBC" <?= (($old['component'] ?? '') === 'Packed RBC') ? 'selected' : '' ?>>Packed RBC</option>
                            <option value="Platelet" <?= (($old['component'] ?? '') === 'Platelet') ? 'selected' : '' ?>>Platelet</option>
                            <option value="Plasma" <?= (($old['component'] ?? '') === 'Plasma') ? 'selected' : '' ?>>Plasma</option>
                            <option value="Cryoprecipitate" <?= (($old['component'] ?? '') === 'Cryoprecipitate') ? 'selected' : '' ?>>Cryoprecipitate</option>
                        </select>
                    </div>
                </div>
            </fieldset>

            <fieldset>
                <legend>Medical Details</legend>
                <div class="form-group">
                    <label for="hospital">Hospital <span class="required">*</span></label>
                    <input type="text" id="hospital" name="hospital"
                           value="<?= $old['hospital'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label for="problem">Problem / Diagnosis <span class="required">*</span></label>
                    <textarea id="problem" name="problem" rows="3" required><?= $old['problem'] ?? '' ?></textarea>
                </div>

                <div class="form-group">
                    <label for="time_of_need">Time of Need <span class="required">*</span></label>
                    <input type="datetime-local" id="time_of_need" name="time_of_need"
                           value="<?= $old['time_of_need'] ?? '' ?>" required>
                </div>
            </fieldset>

            <fieldset>
                <legend>Attendant Information</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="attendant_name">Attendant Name <span class="required">*</span></label>
                        <input type="text" id="attendant_name" name="attendant_name"
                               value="<?= $old['attendant_name'] ?? '' ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="contact">Contact Number <span class="required">*</span></label>
                        <input type="tel" id="contact" name="contact"
                               value="<?= $old['contact'] ?? '' ?>" required>
                    </div>
                </div>
            </fieldset>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Submit Requisition</button>
                <a href="<?= BASE_URL ?>/modules/requisition/index.php" class="btn btn-outline">Cancel</a>
            </div>
        </form>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
