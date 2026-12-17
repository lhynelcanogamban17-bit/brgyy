<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/id upload.php';
requireStaff();

$pdo = db();
$id  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT r.*, d.name AS doc_name, d.fee
     FROM requests r
     JOIN document_types d ON d.id = r.document_type_id
     WHERE r.id = ?'
);
$stmt->execute([$id]);
$req = $stmt->fetch();

if (!$req) {
    flash('error', 'Request not found.');
    go('/dashboard.php');
}

// Handle the payment form or the status form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $problem = null;
    $success = '';

    if ($action === 'payment') {
        $orNumber = trim($_POST['or_number'] ?? '');
        $amount   = (float)($_POST['amount'] ?? 0);
        $problem  = checkPayment($req, $orNumber, $amount);

        if ($problem === null) {
            $upd = $pdo->prepare('UPDATE requests SET or_number = ?, amount_paid = ? WHERE id = ?');
            $upd->execute([$orNumber, $amount, $id]);
            $success = 'Payment recorded.';
        }
    } elseif ($action === 'status') {
        $newStatus = $_POST['new_status'] ?? '';
        $note      = trim($_POST['note'] ?? '');
        $problem   = checkStatusChange($req, $newStatus, $note);

        if ($problem === null) {
            if (changeStatus($id, $req['status'], $newStatus, $note, (int)$_SESSION['staff_id'])) {
                $success = "Status changed to $newStatus.";
            } else {
                $problem = 'Someone else just updated this request. Please reload the page.';
            }
        }
    } else {
        $problem = 'Unknown action.';
    }

    flash($problem === null ? 'success' : 'error', $problem ?? $success);
    go('/view.php?id=' . $id);
}

$logStmt = $pdo->prepare(
    'SELECT l.*, s.full_name AS staff_name
     FROM request_logs l
     LEFT JOIN staff s ON s.id = l.staff_id
     WHERE l.request_id = ?
     ORDER BY l.created_at, l.id'
);
$logStmt->execute([$id]);
$logs = $logStmt->fetchAll();

$nextStatuses = NEXT_STATUS[$req['status']];
$needsPayment = $req['status'] === 'Approved' && (float)$req['fee'] > 0 && empty($req['or_number']);
$canPrint     = in_array($req['status'], ['Ready for Release', 'Released'], true);

// ID attachment: the type shown, the saved file name, and whether the file is on disk
$idLabel     = ID_TYPES[$req['id_type']] ?? 'Not recorded';
$photoName   = (string)($req['id_photo_file'] ?? '');
$photoPath   = $photoName !== '' ? ID_UPLOAD_DIR . '/' . basename($photoName) : '';
$photoOnDisk = $photoPath !== '' && is_file($photoPath);

$pageTitle = 'Request ' . $req['reference_no'];
require_once __DIR__ . '/header.php';
?>
<p><a href="<?= BASE_URL ?>/dashboard.php">&larr; Back to tracking</a></p>
<h1>Request <?= e($req['reference_no']) ?></h1>

<div style="margin-top:14px">
    <strong>ID shown:</strong> <?= e($idLabel) ?>
    <div style="margin-top:8px">
        <?php if ($photoName !== ''): ?>
            <a class="btn" href="<?= BASE_URL ?>/view id photo.php?id=<?= (int)$req['id'] ?>" target="_blank" rel="noopener">View ID attachment</a>
            <?php if (!$photoOnDisk): ?>
                <p style="color:#b3261e;margin:6px 0 0">
                    The file name is saved, but the file was not found in the photo folder: <?= e($photoPath) ?>
                </p>
            <?php endif; ?>
        <?php else: ?>
            <p style="color:#b3261e;margin:6px 0 0">No ID attachment was saved for this request.</p>
        <?php endif; ?>
    </div>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Applicant</h2>
        <p>
            <strong><?= e($req['full_name']) ?></strong><br>
            Birthdate: <?= e($req['birthdate']) ?> (age <?= ageFrom($req['birthdate']) ?>)<br>
            Address: <?= e($req['address']) ?><br>
            Contact: <?= e($req['contact_no'] ?? '-') ?>
        </p>
    </section>

    <section class="card">
        <h2>Request</h2>
        <p>
            <strong>Document:</strong> <?= e($req['doc_name']) ?><br>
            <strong>Fee:</strong> PHP <?= number_format((float)$req['fee'], 2) ?><br>
            <strong>Purpose:</strong> <?= e($req['purpose']) ?><br>
            <strong>Appointment:</strong> <?= e($req['appointment_date']) ?>,
                <?= e(TIME_SLOTS[$req['appointment_time']] ?? $req['appointment_time']) ?><br>
            <strong>Status:</strong> <span class="badge <?= badgeClass($req['status']) ?>"><?= e($req['status']) ?></span><br>
            <strong>Remarks:</strong> <?= e($req['remarks'] ?? '-') ?>
        </p>
        <?php if (!empty($req['or_number'])): ?>
            <p><strong>Payment:</strong> OR <?= e($req['or_number']) ?>, PHP <?= number_format((float)$req['amount_paid'], 2) ?></p>
        <?php endif; ?>
        <?php if ($canPrint): ?>
            <a class="btn" target="_blank" href="<?= BASE_URL ?>/certificate.php?id=<?= $id ?>">Print certificate</a>
        <?php endif; ?>
    </section>
</div>

<?php if ($needsPayment): ?>
<section class="card">
    <h2>Record Payment</h2>
    <form method="post">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="action" value="payment">
        <label>OR number
            <input type="text" name="or_number" maxlength="30" required>
        </label>
        <label>Amount paid (PHP)
            <input type="number" name="amount" step="0.01" min="0" value="<?= number_format((float)$req['fee'], 2, '.', '') ?>" required>
        </label>
        <button type="submit" class="btn">Save payment</button>
    </form>
</section>
<?php endif; ?>

<?php if ($nextStatuses): ?>
<section class="card">
    <h2>Update Status</h2>
    <form method="post">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="action" value="status">
        <label>New status
            <select name="new_status" required>
                <?php foreach ($nextStatuses as $next): ?>
                    <option value="<?= e($next) ?>"><?= e($next) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Note or reason (required when rejecting)
            <textarea name="note" rows="2" maxlength="255"></textarea>
        </label>
        <button type="submit" class="btn">Update status</button>
    </form>
</section>
<?php endif; ?>

<section class="card">
    <h2>History</h2>
    <table>
        <thead><tr><th>Date and time</th><th>New status</th><th>By</th><th>Note</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td><?= e($log['created_at']) ?></td>
                <td><?= e($log['status']) ?></td>
                <td><?= e($log['staff_name'] ?? 'Online request') ?></td>
                <td><?= e($log['note'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php require_once __DIR__ . '/footer.php'; ?>