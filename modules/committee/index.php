<?php

require_once __DIR__ . '/../../config/app.php';

$user = requireAuth();
$pdo  = getDBConnection();


if ($_SERVER['REQUEST_METHOD'] === 'POST' && canManageCommittee()) {
    enforceCSRF();

    $memberId = (int) ($_POST['member_id'] ?? 0);
    $name     = sanitize($_POST['name'] ?? '');
    $dept     = sanitize($_POST['department'] ?? '');
    $room     = sanitize($_POST['room_no'] ?? '');
    $blood    = sanitize($_POST['blood_group'] ?? '');
    $contact  = sanitize($_POST['contact'] ?? '');

    if ($memberId > 0 && $name && $dept && $room && isValidBloodGroup($blood) && $contact) {
        $stmt = $pdo->prepare(
            "UPDATE committee
             SET name = :name, department = :dept, room_no = :room,
                 blood_group = :blood, contact = :contact
             WHERE id = :id"
        );
        $stmt->execute([
            'name'  => $name,
            'dept'  => $dept,
            'room'  => $room,
            'blood' => $blood,
            'contact' => $contact,
            'id'    => $memberId,
        ]);
        setFlash('success', 'Committee member updated successfully.');
    } else {
        setFlash('error', 'Please fill in all fields correctly.');
    }

    redirect(BASE_URL . '/modules/committee/index.php');
}


$stmt = $pdo->query("SELECT * FROM committee WHERE is_active = 1 ORDER BY sort_order ASC");
$members = $stmt->fetchAll();

$pageTitle = 'Committee';
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h2>Committee Members</h2>
    <p class="text-muted">Current Executive Committee — <?= APP_NAME ?></p>
</div>

<div class="committee-grid">
    <?php foreach ($members as $m): ?>
        <div class="committee-card">
            <div class="committee-avatar">
                <?= strtoupper(substr($m['name'], 0, 1)) ?>
            </div>
            <div class="committee-info">
                <h4 class="committee-position"><?= sanitize($m['position']) ?></h4>
                <h3 class="committee-name"><?= sanitize($m['name']) ?></h3>
                <div class="committee-details">
                    <span>🏛️ <?= sanitize($m['department']) ?></span>
                    <span>🚪 Room <?= sanitize($m['room_no']) ?></span>
                    <span class="blood-badge"><?= sanitize($m['blood_group']) ?></span>
                    <span>📞 <?= sanitize($m['contact']) ?></span>
                </div>
            </div>

            <?php if (canManageCommittee()): ?>
                <button class="btn btn-xs btn-outline edit-committee-btn"
                        data-id="<?= $m['id'] ?>"
                        data-name="<?= sanitize($m['name']) ?>"
                        data-department="<?= sanitize($m['department']) ?>"
                        data-room="<?= sanitize($m['room_no']) ?>"
                        data-blood="<?= sanitize($m['blood_group']) ?>"
                        data-contact="<?= sanitize($m['contact']) ?>"
                        data-position="<?= sanitize($m['position']) ?>">
                    ✏️ Edit
                </button>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<?php if (canManageCommittee()): ?>
<!-- Edit Modal -->
<div class="modal-overlay" id="editModal" style="display:none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Committee Member</h3>
            <button class="modal-close" onclick="document.getElementById('editModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" class="form-standard">
            <?= csrfField() ?>
            <input type="hidden" name="member_id" id="edit_member_id">

            <div class="form-group">
                <label>Position</label>
                <input type="text" id="edit_position" readonly class="input-readonly">
            </div>

            <div class="form-group">
                <label for="edit_name">Name <span class="required">*</span></label>
                <input type="text" id="edit_name" name="name" required>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit_department">Department <span class="required">*</span></label>
                    <input type="text" id="edit_department" name="department" required>
                </div>
                <div class="form-group">
                    <label for="edit_room">Room No <span class="required">*</span></label>
                    <input type="text" id="edit_room" name="room_no" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="edit_blood">Blood Group <span class="required">*</span></label>
                    <select id="edit_blood" name="blood_group" required>
                        <?php foreach (BLOOD_GROUPS as $bg): ?>
                            <option value="<?= $bg ?>"><?= $bg ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="edit_contact">Contact <span class="required">*</span></label>
                    <input type="tel" id="edit_contact" name="contact" required>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <button type="button" class="btn btn-outline"
                        onclick="document.getElementById('editModal').style.display='none'">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.edit-committee-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        document.getElementById('edit_member_id').value = btn.dataset.id;
        document.getElementById('edit_position').value = btn.dataset.position;
        document.getElementById('edit_name').value = btn.dataset.name;
        document.getElementById('edit_department').value = btn.dataset.department;
        document.getElementById('edit_room').value = btn.dataset.room;
        document.getElementById('edit_blood').value = btn.dataset.blood;
        document.getElementById('edit_contact').value = btn.dataset.contact;
        document.getElementById('editModal').style.display = 'flex';
    });
});
</script>
<?php endif; ?>

<?php include BASE_PATH . '/includes/footer.php'; ?>
