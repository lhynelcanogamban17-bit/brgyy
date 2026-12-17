<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/id upload.php';

$docTypes = db()->query('SELECT * FROM document_types ORDER BY name')->fetchAll();

$fields = ['full_name', 'birthdate', 'address', 'contact_no', 'document_type_id', 'purpose',
           'appointment_date', 'appointment_time', 'id_type'];
$in        = array_fill_keys($fields, '');
$errors    = [];
$reference = null;
$docName   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $field) {
        $in[$field] = trim($_POST[$field] ?? '');
    }

    $stmt = db()->prepare('SELECT * FROM document_types WHERE id = ?');
    $stmt->execute([(int)$in['document_type_id']]);
    $docType = $stmt->fetch();

    $errors = $docType ? checkNewRequest($in, $docType) : ['Please choose a document.'];
    $errors = array_merge($errors, validate_id_upload($_FILES['id_photo'] ?? null, $in['id_type']));

    if (!$errors) {
        $pdo        = db();
        $storedFile = null;

        try {
            $pdo->beginTransaction();

            // The ID photo is saved first. If the rest fails, it is deleted again in the catch block.
            $storedFile = store_id_photo($_FILES['id_photo']);
            $reference  = newReference();

            $stmt = $pdo->prepare(
                'INSERT INTO requests (reference_no, full_name, birthdate, address, contact_no,
                                       document_type_id, purpose, appointment_date, appointment_time,
                                       id_type, id_photo_file)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $reference,
                $in['full_name'],
                $in['birthdate'],
                $in['address'],
                $in['contact_no'] !== '' ? $in['contact_no'] : null,
                $docType['id'],
                $in['purpose'],
                $in['appointment_date'],
                $in['appointment_time'],
                $in['id_type'],
                $storedFile,
            ]);

            $log = $pdo->prepare("INSERT INTO request_logs (request_id, status, note) VALUES (?, 'Pending', 'Request submitted online')");
            $log->execute([(int)$pdo->lastInsertId()]);

            $pdo->commit();
            $docName = $docType['name'];
                } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($storedFile !== null) {
                delete_id_photo($storedFile);
            }
            $reference = null;
            error_log('[request] ' . $e->getMessage());
            $errors[] = 'We could not save your request. Please try again.'
                . (in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
                    ? ' [Debug: ' . $e->getMessage() . ']' : '');
        }
    }
}

$minDate = (new DateTime('tomorrow'))->format('Y-m-d');
$maxDate = (new DateTime('today'))->modify('+' . MAX_DAYS_AHEAD . ' days')->format('Y-m-d');

$pageTitle = 'Request a Document';
require_once __DIR__ . '/header.php';
?>
<?php if ($reference): ?>
    <section class="card">
        <h1>Request submitted</h1>
        <p>Your reference number is:</p>
        <p class="ref"><?= e($reference) ?></p>
        <p><?= e($docName) ?> on <?= e($in['appointment_date']) ?>, <?= e(TIME_SLOTS[$in['appointment_time']]) ?>.</p>
        <p>Your ID photo has been received for verification. Keep this number. On your appointment date, visit the barangay hall with your original ID.</p>
        <p><a class="btn" href="<?= BASE_URL ?>/index.php">Back to home</a></p>
    </section>
<?php else: ?>
    <section class="card">
        <h1>Request a Document</h1>

        <?php if ($errors): ?>
            <div class="alert alert-error">
                <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <p class="hint">
            Appointments can be booked from <?= e($minDate) ?> to <?= e($maxDate) ?>.
            The barangay hall is closed on Sundays.
        </p>

        <form method="post" enctype="multipart/form-data">
            <label>Full name
                <input type="text" name="full_name" maxlength="100" value="<?= e($in['full_name']) ?>" required>
            </label>
            <label>Birthdate
                <input type="date" name="birthdate" max="<?= e(date('Y-m-d')) ?>" value="<?= e($in['birthdate']) ?>" required>
            </label>
            <label>Address
                <input type="text" name="address" maxlength="255" value="<?= e($in['address']) ?>" required>
            </label>
            <label>Contact number (optional)
                <input type="text" name="contact_no" maxlength="20" value="<?= e($in['contact_no']) ?>">
            </label>
            <label>Document
                <select name="document_type_id" required>
                    <option value="">-- Select --</option>
                    <?php foreach ($docTypes as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" <?= $in['document_type_id'] === (string)$d['id'] ? 'selected' : '' ?>>
                            <?= e($d['name']) ?> (<?= (float)$d['fee'] > 0 ? 'PHP ' . number_format((float)$d['fee'], 2) : 'Free' ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Purpose of the request
                <input type="text" name="purpose" maxlength="255" value="<?= e($in['purpose']) ?>" required>
            </label>

            <label>Type of ID you are showing for verification
                <select name="id_type" required>
                    <option value="">-- Select --</option>
                    <?php foreach (ID_TYPES as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $in['id_type'] === $key ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Photo of your ID (JPG or PNG, up to 5 MB)
                <input type="file" name="id_photo" accept="image/jpeg,image/png" required>
            </label>
            <p class="hint">
                Use a clear, well-lit photo with all four corners visible. Your name and photo must be readable.
                The ID is used only to verify the details you gave.
            </p>

            <label>Appointment date
                <input type="date" name="appointment_date" min="<?= e($minDate) ?>" max="<?= e($maxDate) ?>"
                       value="<?= e($in['appointment_date']) ?>" required>
            </label>
            <label>Time slot
                <select name="appointment_time" required>
                    <option value="">-- Select --</option>
                    <?php foreach (TIME_SLOTS as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $in['appointment_time'] === (string)$value ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn">Submit request</button>
        </form>
    </section>
<?php endif; ?>
<?php require_once __DIR__ . '/footer.php'; ?>