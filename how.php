<?php
require_once __DIR__ . '/functions.php';

$docTypes = db()->query('SELECT * FROM document_types ORDER BY name')->fetchAll();

$pageTitle = 'How It Works';
require_once __DIR__ . '/header.php';
?>
<section class="card">
    <h1>How It Works</h1>

    <h2>For residents</h2>
    <ol>
        <li>Click <strong>Request a Document</strong> on the welcome page.</li>
        <li>Fill in your full name, birthdate, address, and the purpose of the request.</li>
        <li>Choose the document, an appointment date, and a time slot.</li>
        <li>Click <strong>Submit request</strong>. Write down your <strong>reference number</strong>.</li>
        <li>On your appointment date, go to the barangay hall with a valid ID and your reference number.</li>
        <li>The staff will check your request and tell you the amount to pay. Pay at the cashier.</li>
        <li>After the payment is recorded, the staff will prepare your document. Claim it at the barangay hall.</li>
    </ol>

    <h2>Booking rules</h2>
    <ul>
        <li>Appointments can be booked from tomorrow up to <?= MAX_DAYS_AHEAD ?> days ahead.</li>
        <li>The barangay hall is closed on Sundays.</li>
        <li>Each time slot accepts up to <?= MAX_PER_SLOT ?> bookings per day.</li>
        <li>You can have only one open request per document.</li>
    </ul>

    <h2>Documents and fees</h2>
    <table>
        <thead><tr><th>Document</th><th>Fee</th><th>Minimum age</th></tr></thead>
        <tbody>
        <?php foreach ($docTypes as $d): ?>
            <tr>
                <td><?= e($d['name']) ?></td>
                <td><?= (float)$d['fee'] > 0 ? 'PHP ' . number_format((float)$d['fee'], 2) : 'Free' ?></td>
                <td><?= (int)$d['min_age'] > 0 ? (int)$d['min_age'] . ' years old and above' : 'No minimum' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Request status</h2>
    <table>
        <thead><tr><th>Status</th><th>Meaning</th></tr></thead>
        <tbody>
            <tr><td>Pending</td><td>Submitted and waiting for staff review.</td></tr>
            <tr><td>Approved</td><td>Accepted. Pay the fee at the cashier on your appointment date.</td></tr>
            <tr><td>Ready for Release</td><td>Payment is recorded. The document is being prepared for you.</td></tr>
            <tr><td>Released</td><td>The document has been given to you.</td></tr>
            <tr><td>Rejected</td><td>Not approved. The staff will tell you the reason at the barangay hall.</td></tr>
        </tbody>
    </table>

    <h2>For barangay staff</h2>
    <ol>
        <li>Log in with your username and password.</li>
        <li>The dashboard lists all requests. Search by reference number or name, or filter by status or date.</li>
        <li>Open a request. Approve it, or reject it and write the reason.</li>
        <li>After the resident pays, enter the OR number and the amount paid.</li>
        <li>Mark the request as <strong>Ready for Release</strong>, then print the certificate.</li>
        <li>Mark it as <strong>Released</strong> when the resident claims it (on or after the appointment date).</li>
    </ol>
</section>
<?php require_once __DIR__ . '/footer.php'; ?>