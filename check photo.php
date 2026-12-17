<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/id upload.php';

$id = (int)($_GET['id'] ?? 0);

echo "<pre>";
echo "Folder used by the code: " . ID_UPLOAD_DIR . "\n";
echo "Folder exists: " . (is_dir(ID_UPLOAD_DIR) ? 'yes' : 'NO') . "\n\n";

$stmt = db()->prepare('SELECT id, reference_no, id_photo_file FROM requests WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    echo "No request with id $id\n</pre>";
    exit;
}

echo "Request: " . $row['reference_no'] . "\n";
echo "id_photo_file saved in database: " . var_export($row['id_photo_file'], true) . "\n";

if (!empty($row['id_photo_file'])) {
    $path = ID_UPLOAD_DIR . '/' . basename($row['id_photo_file']);
    echo "Full path checked: $path\n";
    echo "File exists at that path: " . (is_file($path) ? 'yes' : 'NO') . "\n";
}

echo "\nFiles in the folder:\n";
if (is_dir(ID_UPLOAD_DIR)) {
    foreach (scandir(ID_UPLOAD_DIR) as $f) {
        echo "  $f\n";
    }
}
echo "</pre>";