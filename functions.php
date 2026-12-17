<?php
/*
 * Shared helpers: navigation, staff login check, reference numbers and the business rules.
 */
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Statuses that still hold a time slot
const ACTIVE_STATUSES = ['Pending', 'Approved', 'Ready for Release'];

// Workflow: current status => statuses it may move to
const NEXT_STATUS = [
    'Pending'           => ['Approved', 'Rejected'],
    'Approved'          => ['Ready for Release'],
    'Ready for Release' => ['Released'],
    'Released'          => [],
    'Rejected'          => [],
];

/** Escapes text for safe HTML output. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Redirects to a page of the app. */
function go(string $page): void
{
    header('Location: ' . BASE_URL . $page);
    exit;
}

/** Stores a message for the next page. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Only logged-in staff may open a page. */
function requireStaff(): void
{
    if (empty($_SESSION['staff_id'])) {
        flash('error', 'Please log in as staff to continue.');
        go('/login.php');
    }
}

/** Age in full years from a Y-m-d birthdate. */
function ageFrom(string $birthdate): int
{
    return (new DateTime($birthdate))->diff(new DateTime('today'))->y;
}

/** Creates a reference number such as BRG-2026-3F9A1C. */
function newReference(): string
{
    return 'BRG-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/** CSS class for a status badge. */
function badgeClass(string $status): string
{
    return 'badge-' . strtolower(str_replace(' ', '-', $status));
}

/** Builds "?,?,?" for an IN (...) clause. */
function placeholders(array $items): string
{
    return implode(',', array_fill(0, count($items), '?'));
}

/**
 * RULES FOR A NEW REQUEST
 * Returns a list of error messages. An empty list means the request is accepted.
 */
function checkNewRequest(array $in, array $docType): array
{
    $errors = [];

    if (strlen($in['full_name']) < 3) {
        $errors[] = 'Please enter your full name.';
    }
    if ($in['address'] === '') {
        $errors[] = 'Please enter your address.';
    }
    if (strlen($in['purpose']) < 5) {
        $errors[] = 'Please state the purpose (at least 5 characters).';
    }

    // Rule 1: the birthdate must be valid and the applicant must meet the minimum age
    $birth   = DateTime::createFromFormat('Y-m-d', $in['birthdate']);
    $birthOk = $birth !== false && $birth <= new DateTime('today');

    if (!$birthOk) {
        $errors[] = 'Please enter a valid birthdate.';
    } elseif (ageFrom($in['birthdate']) < (int)$docType['min_age']) {
        $errors[] = $docType['name'] . ' is for residents aged ' . (int)$docType['min_age'] . ' and above.';
    }

    // Rule 2: the date must be inside the booking window and must not be a Sunday
    $earliest = (new DateTime('tomorrow'))->format('Y-m-d');
    $latest   = (new DateTime('today'))->modify('+' . MAX_DAYS_AHEAD . ' days')->format('Y-m-d');
    $date     = DateTime::createFromFormat('Y-m-d', $in['appointment_date']);
    $dateOk   = $date !== false && $date->format('Y-m-d') === $in['appointment_date'];

    if (!$dateOk || $in['appointment_date'] < $earliest || $in['appointment_date'] > $latest) {
        $errors[] = "Choose an appointment date from $earliest to $latest.";
    } elseif ((int)$date->format('N') === 7) {
        $errors[] = 'The barangay hall is closed on Sundays. Please choose another date.';
    } elseif (!array_key_exists($in['appointment_time'], TIME_SLOTS)) {
        $errors[] = 'Please choose a time slot.';
    } else {
        // Rule 3: each time slot holds a limited number of bookings per day
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM requests
             WHERE appointment_date = ? AND appointment_time = ? AND status IN (' . placeholders(ACTIVE_STATUSES) . ')'
        );
        $stmt->execute(array_merge([$in['appointment_date'], $in['appointment_time']], ACTIVE_STATUSES));
        if ((int)$stmt->fetchColumn() >= MAX_PER_SLOT) {
            $errors[] = 'That time slot is already full. Please choose another time.';
        }
    }

    // Rule 4: one open request per person per document
    if ($birthOk) {
        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM requests
             WHERE full_name = ? AND birthdate = ? AND document_type_id = ? AND status IN (' . placeholders(ACTIVE_STATUSES) . ')'
        );
        $stmt->execute(array_merge([$in['full_name'], $in['birthdate'], $docType['id']], ACTIVE_STATUSES));
        if ((int)$stmt->fetchColumn() > 0) {
            $errors[] = 'You already have an open request for this document. Please wait until it is finished.';
        }
    }

    return $errors;
}

/**
 * RULES FOR A STATUS CHANGE (staff)
 * Returns an error message, or null when the change is allowed.
 */
function checkStatusChange(array $req, string $newStatus, string $note): ?string
{
    // Rule 5: only the allowed steps of the workflow
    if (!in_array($newStatus, NEXT_STATUS[$req['status']] ?? [], true)) {
        return "A request that is \"{$req['status']}\" cannot be changed to \"$newStatus\".";
    }
    // Rule 6: a rejection needs a reason
    if ($newStatus === 'Rejected' && $note === '') {
        return 'Please give a reason when rejecting a request.';
    }
    // Rule 7: a paid document needs its payment recorded before it is ready
    if ($newStatus === 'Ready for Release' && (float)$req['fee'] > 0 && empty($req['or_number'])) {
        return 'Record the payment (OR number and amount) first.';
    }
    // Rule 8: release only on or after the appointment date
    if ($newStatus === 'Released' && $req['appointment_date'] > date('Y-m-d')) {
        return 'This document can only be released on or after ' . $req['appointment_date'] . '.';
    }
    return null;
}

/**
 * RULES FOR A PAYMENT (staff)
 * Returns an error message, or null when the payment is valid.
 */
function checkPayment(array $req, string $orNumber, float $amount): ?string
{
    // Rule 9: payment is recorded only for approved, unpaid, paid-type documents
    if ($req['status'] !== 'Approved') {
        return 'Payments can only be recorded for Approved requests.';
    }
    if (!empty($req['or_number'])) {
        return 'A payment is already recorded for this request.';
    }
    if ((float)$req['fee'] <= 0) {
        return 'This document is free, so no payment is needed.';
    }
    // Rule 10: OR number format and uniqueness
    if (!preg_match('/^[A-Za-z0-9-]{3,30}$/', $orNumber)) {
        return 'OR number must be 3 to 30 letters, digits or dashes.';
    }
    $stmt = db()->prepare('SELECT COUNT(*) FROM requests WHERE or_number = ?');
    $stmt->execute([$orNumber]);
    if ((int)$stmt->fetchColumn() > 0) {
        return 'That OR number has already been used.';
    }
    // Rule 11: the amount must cover the fee
    if ($amount < (float)$req['fee']) {
        return 'Amount must be at least PHP ' . number_format((float)$req['fee'], 2) . '.';
    }
    return null;
}

/**
 * Changes a request's status and writes the history entry.
 * Returns false if another staff member changed the status first.
 */
function changeStatus(int $id, string $from, string $to, string $note, int $staffId): bool
{
    $pdo = db();
    $pdo->beginTransaction();

    $update = $pdo->prepare('UPDATE requests SET status = ?, remarks = ? WHERE id = ? AND status = ?');
    $update->execute([$to, $note !== '' ? $note : null, $id, $from]);

    if ($update->rowCount() === 0) {
        $pdo->rollBack();
        return false;
    }

    $log = $pdo->prepare('INSERT INTO request_logs (request_id, status, note, staff_id) VALUES (?, ?, ?, ?)');
    $log->execute([$id, $to, $note !== '' ? $note : null, $staffId]);

    $pdo->commit();
    return true;
}