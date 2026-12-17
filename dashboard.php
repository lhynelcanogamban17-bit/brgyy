<?php
require_once __DIR__ . '/functions.php';
requireStaff();

$pdo    = db();
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
$date   = is_string($_GET['date'] ?? null) ? $_GET['date'] : '';

// Number of requests per status (summary cards)
$counts = [];
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM requests GROUP BY status') as $row) {
    $counts[$row['status']] = (int)$row['total'];
}

// Request list with optional search and filters
$sql = 'SELECT r.*, d.name AS doc_name
        FROM requests r
        JOIN document_types d ON d.id = r.document_type_id
        WHERE 1 = 1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (r.reference_no LIKE ? OR r.full_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if (array_key_exists($status, NEXT_STATUS)) {
    $sql .= ' AND r.status = ?';
    $params[] = $status;
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $sql .= ' AND r.appointment_date = ?';
    $params[] = $date;
}
$sql .= ' ORDER BY r.appointment_date, r.appointment_time';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Staff Dashboard';
require_once __DIR__ . '/header.php';
?>
<h1>Track Requests</h1>

<div class="stats">
    <?php foreach (array_keys(NEXT_STATUS) as $s): ?>
        <div class="stat">
            <span class="badge <?= badgeClass($s) ?>"><?= e($s) ?></span>
            <strong><?= $counts[$s] ?? 0 ?></strong>
        </div>
    <?php endforeach; ?>
</div>

<form method="get" class="card">
    <div class="grid-2">
        <label>Search by reference number or name
            <input type="text" name="q" value="<?= e($search) ?>">
        </label>
        <label>Appointment date
            <input type="date" name="date" value="<?= e($date) ?>">
        </label>
    </div>
    <label>Status
        <select name="status">
            <option value="">All statuses</option>
            <?php foreach (array_keys(NEXT_STATUS) as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit" class="btn">Filter</button>
    <a href="<?= BASE_URL ?>/dashboard.php">Clear</a>
</form>

<div class="card">
    <?php if (!$rows): ?>
        <p>No requests found.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr><th>Reference</th><th>Name</th><th>Document</th><th>Appointment</th><th>Status</th><th></th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['reference_no']) ?></td>
                <td><?= e($r['full_name']) ?></td>
                <td><?= e($r['doc_name']) ?></td>
                <td>
                    <?= e($r['appointment_date']) ?><br>
                    <small><?= e(TIME_SLOTS[$r['appointment_time']] ?? $r['appointment_time']) ?></small>
                </td>
                <td><span class="badge <?= badgeClass($r['status']) ?>"><?= e($r['status']) ?></span></td>
                <td><a href="<?= BASE_URL ?>/view.php?id=<?= (int)$r['id'] ?>">Open</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>