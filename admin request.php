<?php
/**
 * admin_requests.php - the staff list of requests, filtered by status.
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/id upload.php';
require_once __DIR__ . '/staff auth.php';

require_staff();

const LIST_STATUSES = ['Pending', 'Approved', 'Rejected'];

$filter = (string)($_GET['status'] ?? 'Pending');
if (!in_array($filter, LIST_STATUSES, true)) {
    $filter = 'Pending';
}

// The current status of each request is the newest entry in its log.
$stmt = db()->prepare(
    'SELECT t.* FROM (
         SELECT r.id, r.reference_no, r.full_name, r.id_type, r.appointment_date, r.appointment_time,
                d.name AS doc_name,
                (SELECT l.status FROM request_logs l WHERE l.request_id = r.id
                 ORDER BY l.id DESC LIMIT 1) AS current_status
         FROM requests r
         JOIN document_types d ON d.id = r.document_type_id
     ) AS t
     WHERE t.current_status = ?
     ORDER BY t.appointment_date, t.id'
);
$stmt->execute([$filter]);
$rows = $stmt->fetchAll();

$pageTitle = 'Requests';
require_once __DIR__ . '/header.php';
?>
<section class="card">
    <h1>Requests: <?= e($filter) ?></h1>

    <p>
        <?php foreach (LIST_STATUSES as $status): ?>
            <a class="btn" href="admin_requests.php?status=<?= e($status) ?>"><?= e($status) ?></a>
        <?php endforeach; ?>
    </p>

    <?php if (!$rows): ?>
        <p>No requests with this status.</p>
    <?php else: ?>
        <table>
            <tr><th>Reference</th><th>Name</th><th>Document</th><th>ID shown</th><th>Appointment</th><th></th></tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['reference_no']) ?></td>
                    <td><?= e($r['full_name']) ?></td>
                    <td><?= e($r['doc_name']) ?></td>
                    <td><?= e(ID_TYPES[$r['id_type']] ?? '-') ?></td>
                    <td><?= e($r['appointment_date']) ?> <?= e(TIME_SLOTS[$r['appointment_time']] ?? '') ?></td>
                    <td><a href="admin review.php?id=<?= (int)$r['id'] ?>">Review</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/footer.php'; ?><?php
/**
 * admin_requests.php - the staff list of requests, filtered by status.
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/id upload.php';
require_once __DIR__ . '/staff_auth.php';

require_staff();

const LIST_STATUSES = ['Pending', 'Approved', 'Rejected'];

$filter = (string)($_GET['status'] ?? 'Pending');
if (!in_array($filter, LIST_STATUSES, true)) {
    $filter = 'Pending';
}

// The current status of each request is the newest entry in its log.
$stmt = db()->prepare(
    'SELECT t.* FROM (
         SELECT r.id, r.reference_no, r.full_name, r.id_type, r.appointment_date, r.appointment_time,
                d.name AS doc_name,
                (SELECT l.status FROM request_logs l WHERE l.request_id = r.id
                 ORDER BY l.id DESC LIMIT 1) AS current_status
         FROM requests r
         JOIN document_types d ON d.id = r.document_type_id
     ) AS t
     WHERE t.current_status = ?
     ORDER BY t.appointment_date, t.id'
);
$stmt->execute([$filter]);
$rows = $stmt->fetchAll();

$pageTitle = 'Requests';
require_once __DIR__ . '/header.php';
?>
<section class="card">
    <h1>Requests: <?= e($filter) ?></h1>

    <p>
        <?php foreach (LIST_STATUSES as $status): ?>
            <a class="btn" href="admin requests.php?status=<?= e($status) ?>"><?= e($status) ?></a>
        <?php endforeach; ?>
    </p>

    <?php if (!$rows): ?>
        <p>No requests with this status.</p>
    <?php else: ?>
        <table>
            <tr><th>Reference</th><th>Name</th><th>Document</th><th>ID shown</th><th>Appointment</th><th></th></tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['reference_no']) ?></td>
                    <td><?= e($r['full_name']) ?></td>
                    <td><?= e($r['doc_name']) ?></td>
                    <td><?= e(ID_TYPES[$r['id_type']] ?? '-') ?></td>
                    <td><?= e($r['appointment_date']) ?> <?= e(TIME_SLOTS[$r['appointment_time']] ?? '') ?></td>
                    <td><a href="admin review.php?id=<?= (int)$r['id'] ?>">Review</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/footer.php'; ?><?php
/**
 * admin_requests.php - the staff list of requests, filtered by status.
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/id_upload.php';
require_once __DIR__ . '/staff_auth.php';

require_staff();

const LIST_STATUSES = ['Pending', 'Approved', 'Rejected'];

$filter = (string)($_GET['status'] ?? 'Pending');
if (!in_array($filter, LIST_STATUSES, true)) {
    $filter = 'Pending';
}

// The current status of each request is the newest entry in its log.
$stmt = db()->prepare(
    'SELECT t.* FROM (
         SELECT r.id, r.reference_no, r.full_name, r.id_type, r.appointment_date, r.appointment_time,
                d.name AS doc_name,
                (SELECT l.status FROM request_logs l WHERE l.request_id = r.id
                 ORDER BY l.id DESC LIMIT 1) AS current_status
         FROM requests r
         JOIN document_types d ON d.id = r.document_type_id
     ) AS t
     WHERE t.current_status = ?
     ORDER BY t.appointment_date, t.id'
);
$stmt->execute([$filter]);
$rows = $stmt->fetchAll();

$pageTitle = 'Requests';
require_once __DIR__ . '/header.php';
?>
<section class="card">
    <h1>Requests: <?= e($filter) ?></h1>

    <p>
        <?php foreach (LIST_STATUSES as $status): ?>
            <a class="btn" href="admin_requests.php?status=<?= e($status) ?>"><?= e($status) ?></a>
        <?php endforeach; ?>
    </p>

    <?php if (!$rows): ?>
        <p>No requests with this status.</p>
    <?php else: ?>
        <table>
            <tr><th>Reference</th><th>Name</th><th>Document</th><th>ID shown</th><th>Appointment</th><th></th></tr>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['reference_no']) ?></td>
                    <td><?= e($r['full_name']) ?></td>
                    <td><?= e($r['doc_name']) ?></td>
                    <td><?= e(ID_TYPES[$r['id_type']] ?? '-') ?></td>
                    <td><?= e($r['appointment_date']) ?> <?= e(TIME_SLOTS[$r['appointment_time']] ?? '') ?></td>
                    <td><a href="admin_review.php?id=<?= (int)$r['id'] ?>">Review</a></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>
<?php require_once __DIR__ . '/footer.php'; ?>