<?php
/**
 * admin_review.php - staff review of one request: the ID photo, the resident's details,
 * a verification checklist, and the approve or reject decision.
 * Usage: admin_review.php?id=REQUEST_ID
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/id_upload.php';
require_once __DIR__ . '/staff_auth.php';

require_staff();

/** Checks a staff member must confirm before a request can be approved. */
const REVIEW_CHECKS = [
    'name'      => 'The name on the ID matches the request',
    'birthdate' => 'The birthdate on the ID matches the request',
    'photo'     => 'The photo on the ID matches the person',
    'validity'  => 'The ID is valid and not expired',
];

/** The latest status of a request, taken from its log. Null when nothing is logged yet. */
function latest_status(PDO $pdo, int $requestId): ?string
{
    $stmt = $pdo->prepare('SELECT status FROM request_logs WHERE request_id = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$requestId]);
    $status = $stmt->fetchColumn();
    return $status === false ? null : (string)$status;
}

/** Saves the decision. The request row is locked so that it can only be decided once. */
function record_decision(int $requestId, string $decision, array $checks, string $note): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT id FROM requests WHERE id = ? FOR UPDATE');
        $lock->execute([$requestId]);
        if ($lock->fetchColumn() === false) {
            throw new RuntimeException('That request does not exist.');
        }
        if ((latest_status($pdo, $requestId) ?? 'Pending') !== 'Pending') {
            throw new RuntimeException('This request has already been decided.');
        }

        $by  = 'staff #' . (int)$_SESSION['staff_id'];
        $log = $decision === 'Approved'
            ? "Approved by $by after ID check: " . implode(', ', $checks) . '.'
            : "Rejected by $by: $note";

        $stmt = $pdo->prepare('INSERT INTO request_logs (request_id, status, note) VALUES (?, ?, ?)');
        $stmt->execute([$requestId, $decision, $log]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

// ---------------------------------------------------------------------
// Load the request and check that its ID photo is on disk
// ---------------------------------------------------------------------
$requestId = (int)($_GET['id'] ?? 0);

$stmt = db()->prepare(
    'SELECT r.*, d.name AS doc_name
     FROM requests r
     JOIN document_types d ON d.id = r.document_type_id
     WHERE r.id = ?'
);
$stmt->execute([$requestId]);
$req = $stmt->fetch() ?: null;

$photoOk = $req !== null && !empty($req['id_photo_file'])
    && is_file(ID_UPLOAD_DIR . '/' . basename($req['id_photo_file']));

// ---------------------------------------------------------------------
// Decision (POST). It saves, then redirects, so a refresh cannot repeat it.
// ---------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $req !== null) {
    admin_check_csrf();
    $action = (string)($_POST['action'] ?? '');
    $note   = trim((string)($_POST['note'] ?? ''));

    try {
        if (!$photoOk) {
            throw new RuntimeException('There is no ID photo on file, so this request cannot be decided yet.');
        }
        if ($action === 'approve') {
            $submitted = is_array($_POST['checks'] ?? null) ? $_POST['checks'] : [];
            $checked   = array_keys(array_intersect_key($submitted, REVIEW_CHECKS));
            if (count($checked) !== count(REVIEW_CHECKS)) {
                throw new RuntimeException('Please confirm every verification check before approving.');
            }
            record_decision($requestId, 'Approved', $checked, '');
            $_SESSION['review_flash'] = ['success', 'Request approved.'];
        } elseif ($action === 'reject') {
            if ($note === '') {
                throw new RuntimeException('Please write a reason for rejecting the request.');
            }
            record_decision($requestId, 'Rejected', [], $note);
            $_SESSION['review_flash'] = ['success', 'Request rejected.'];
        } else {
            throw new RuntimeException('Unknown action.');
        }
    } catch (RuntimeException $e) {
        $_SESSION['review_flash'] = ['error', $e->getMessage()];
    } catch (PDOException $e) {
        error_log('[review] ' . $e->getMessage());
        $_SESSION['review_flash'] = ['error', 'A database error occurred. Please try again.'];
    }

    header('Location: admin_review.php?id=' . $requestId);
    exit;
}

// ---------------------------------------------------------------------
// Data for the page
// ---------------------------------------------------------------------
$flash = $_SESSION['review_flash'] ?? null;
unset($_SESSION['review_flash']);

$status = $req !== null ? (latest_status(db(), $requestId) ?? 'Pending') : null;

$logStmt = db()->prepare('SELECT status, note FROM request_logs WHERE request_id = ? ORDER BY id');
$logStmt->execute([$requestId]);
$history = $logStmt->fetchAll();

$pageTitle = $req !== null ? 'Review ' . $req['reference_no'] : 'Review request';
require_once __DIR__ . '/header.php';
?>
<style>
    .review-grid { display: grid; grid-template-columns: 1.1fr 1fr; gap: 24px; align-items: start; }
    .id-photo { max-width: 100%; border: 1px solid #ccc; border-radius: 6px; }
    .check-row { display: block; margin: 8px 0; font-weight: normal; }
    .btn-danger { background: #b3261e; }
    @media (max-width: 800px) { .review-grid { grid-template-columns: 1fr; } }
</style>

<?php if ($flash): ?>
    <div class="alert alert-<?= $flash[0] === 'error' ? 'error' : 'success' ?>"><?= e($flash[1]) ?></div>
<?php endif; ?>

<?php if ($req === null): ?>
    <section class="card">
        <p>That request was not found.</p>
        <p><a href="admin_requests.php">Back to the list</a></p>
    </section>
<?php else: ?>
    <section class="card">
        <h1>Request <?= e($req['reference_no']) ?></h1>
        <p>Status: <strong><?= e($status) ?></strong></p>

        <div class="review-grid">
            <div>
                <h3>ID photo</h3>
                <?php if ($photoOk): ?>
                    <a href="<?= BASE_URL ?>/view_id_photo.php?id=<?= $requestId ?>" target="_blank" rel="noopener">
                        <img class="id-photo" src="<?= BASE_URL ?>/view_id_photo.php?id=<?= $requestId ?>" alt="ID photo">
                    </a>
                    <p class="hint">Click the photo to open it full size in a new tab.</p>
                <?php else: ?>
                    <div class="alert alert-error">No ID photo is on file for this request.</div>
                <?php endif; ?>
            </div>

            <div>
                <h3>Details given by the resident</h3>
                <table>
                    <tr><th>Full name</th><td><?= e($req['full_name']) ?></td></tr>
                    <tr><th>Birthdate</th><td><?= e($req['birthdate']) ?></td></tr>
                    <tr><th>Address</th><td><?= e($req['address']) ?></td></tr>
                    <tr><th>Contact</th><td><?= e($req['contact_no'] ?: '-') ?></td></tr>
                    <tr><th>Document</th><td><?= e($req['doc_name']) ?></td></tr>
                    <tr><th>Purpose</th><td><?= e($req['purpose']) ?></td></tr>
                    <tr><th>Appointment</th>
                        <td><?= e($req['appointment_date']) ?>, <?= e(TIME_SLOTS[$req['appointment_time']] ?? $req['appointment_time']) ?></td></tr>
                    <tr><th>ID shown</th><td><?= e(ID_TYPES[$req['id_type']] ?? 'Not recorded') ?></td></tr>
                </table>

                <h3>Decision</h3>
                <?php if ($status !== 'Pending'): ?>
                    <p>This request is already <strong><?= e($status) ?></strong>. No further decision can be made.</p>
                <?php else: ?>
                    <form method="post" action="admin_review.php?id=<?= $requestId ?>">
                        <input type="hidden" name="csrf" value="<?= e(admin_csrf_token()) ?>">
                        <p class="hint">Confirm each check against the photo before approving.</p>

                        <?php foreach (REVIEW_CHECKS as $key => $label): ?>
                            <label class="check-row">
                                <input type="checkbox" name="checks[<?= e($key) ?>]" value="1">
                                <?= e($label) ?>
                            </label>
                        <?php endforeach; ?>

                        <label>Note (required when rejecting)
                            <textarea name="note" rows="3" maxlength="255"></textarea>
                        </label>

                        <button type="submit" name="action" value="approve" class="btn"
                                <?= $photoOk ? '' : 'disabled' ?>>Approve</button>
                        <button type="submit" name="action" value="reject" class="btn btn-danger">Reject</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <h3>History</h3>
        <table>
            <tr><th>Status</th><th>Note</th></tr>
            <?php foreach ($history as $entry): ?>
                <tr><td><?= e($entry['status']) ?></td><td><?= e($entry['note']) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </section>
<?php endif; ?>
<?php require_once __DIR__ . '/footer.php'; ?>