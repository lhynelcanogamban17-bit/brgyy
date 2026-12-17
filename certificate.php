<?php
/*
 * Printable certificate. Staff only, and only for Ready for Release or Released requests.
 */
require_once __DIR__ . '/functions.php';
requireStaff();

$stmt = db()->prepare(
    'SELECT r.*, d.name AS doc_name
     FROM requests r
     JOIN document_types d ON d.id = r.document_type_id
     WHERE r.id = ?'
);
$stmt->execute([(int)($_GET['id'] ?? 0)]);
$req = $stmt->fetch();

if (!$req) {
    exit('Request not found.');
}
if (!in_array($req['status'], ['Ready for Release', 'Released'], true)) {
    exit('This document is not ready for printing yet.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= e($req['doc_name']) ?> | <?= e($req['reference_no']) ?></title>
    <link rel="stylesheet" href="</new.css">
</head>
<body class="certificate">
<div class="cert">
    <p class="center">
        Republic of the Philippines<br>
        <?= e(MUNICIPALITY) ?><br>
        <strong>OFFICE OF THE PUNONG BARANGAY</strong><br>
        <strong><?= e(strtoupper(BARANGAY_NAME)) ?></strong>
    </p>

    <h1 class="center"><?= e(strtoupper($req['doc_name'])) ?></h1>

    <p>TO WHOM IT MAY CONCERN:</p>
    <p class="indent">
        This is to certify that <strong><?= e(strtoupper($req['full_name'])) ?></strong>,
        residing at <?= e($req['address']) ?>, <?= e(BARANGAY_NAME) ?>, has requested this certificate
        for the purpose of <strong><?= e($req['purpose']) ?></strong>.
    </p>
    <p class="indent">Issued this <?= date('jS') ?> day of <?= date('F Y') ?> at the Barangay Hall.</p>

    <div class="signature">
        <p>Reference No.: <?= e($req['reference_no']) ?></p>
        <p class="sign-line">Punong Barangay / Authorized Official</p>
    </div>
</div>

<p class="center no-print"><button class="btn" onclick="window.print()">Print</button></p>
</body>
</html>