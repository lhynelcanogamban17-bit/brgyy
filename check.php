<?php
/**
 * check_status.php - residents check their request with the reference number.
 * It shows the status, what to do next, and the appointment. The staff reason is shown only for rejections.
 */
require_once __DIR__ . '/functions.php';

/** The message a resident sees for each status. */
function resident_status_message(array $r): string
{
    $status = $r['status'] ?? 'Pending';
    switch ($status) {
        case 'Pending':
            return 'Your request has been received and is waiting to be reviewed.';
        case 'Approved':
            return ((float)$r['fee'] > 0 && empty($r['or_number']))
                ? 'Your request is approved. Please pay the fee at the barangay hall, then wait for your document to be ready.'
                : 'Your request is approved. Please wait until your document is ready for release.';
        case 'Ready for Release':
            return 'Your document is ready. Visit the barangay hall on your appointment date with a valid ID and your reference number.';
        case 'Released':
            return 'Your document has been released. Thank you.';
        case 'Rejected':
            return 'Your request was not approved. The reason is shown below. You may submit a new request.';
        default:
            return 'Your request status is ' . $status . '.';
    }
}

$reference = strtoupper(trim((string)($_POST['reference'] ?? '')));
$result    = null;
$message   = '';
$error     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($reference === '') {
        $error = 'Please enter your reference number.';
    } else {
        $stmt = db()->prepare(
            'SELECT r.reference_no, r.status, r.remarks, r.or_number,
                    r.appointment_date, r.appointment_time, d.name AS doc_name, d.fee
             FROM requests r
             JOIN document_types d ON d.id = r.document_type_id
             WHERE r.reference_no = ?'
        );
        $stmt->execute([$reference]);
        $row = $stmt->fetch();

        if ($row) {
            $result  = $row;
            $message = resident_status_message($row);
        } else {
            $error = 'No request matches that reference number.';
        }
    }
}

$pageTitle = 'Check My Request';
require_once __DIR__ . '/header.php';
?>
<section class="card">
    <h1>Check My Request</h1>
    <p class="hint">Enter the reference number you received when you submitted your request.</p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="">
        <label>Reference number
            <input type="text" name="reference" maxlength="30" value="<?= e($reference) ?>"
                   placeholder="BRG-2026-XXXXXX" required>
        </label>
        <button type="submit" class="btn">Check status</button>
    </form>
</section>

<?php if ($result !== null): ?>
<section class="card">
    <h2>Your request</h2>
    <p>
        <strong>Reference:</strong> <?= e($result['reference_no']) ?><br>
        <strong>Document:</strong> <?= e($result['doc_name']) ?><br>
        <strong>Status:</strong>
        <span class="badge <?= badgeClass($result['status'] ?? 'Pending') ?>"><?= e($result['status'] ?? 'Pending') ?></span>
    </p>

    <div class="alert"><?= e($message) ?></div>

    <?php if (!empty($result['appointment_date'])): ?>
        <p><strong>Appointment:</strong> <?= e($result['appointment_date']) ?>,
            <?= e(TIME_SLOTS[$result['appointment_time']] ?? $result['appointment_time']) ?></p>
    <?php endif; ?>

    <?php if (!empty($result['or_number'])): ?>
        <p><strong>Payment:</strong> Recorded (OR <?= e($result['or_number']) ?>)</p>
    <?php endif; ?>

    <?php if (($result['status'] ?? '') === 'Rejected' && !empty($result['remarks'])): ?>
        <p><strong>Reason:</strong> <?= e($result['remarks']) ?></p>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php require_once __DIR__ . '/footer.php'; ?>