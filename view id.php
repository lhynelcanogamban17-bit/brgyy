<?php
/**
 * view_id_photo.php - staff only. Shows the ID photo attached to a request.
 * Usage: view_id_photo.php?id=REQUEST_ID
 */
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/id upload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// IMPORTANT: replace this check with the same staff login check your other staff pages use.
if (empty($_SESSION['staff_id'])) {
    http_response_code(403);
    exit('Staff login required.');
}

$requestId = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT id_photo_file FROM requests WHERE id = ?');
$stmt->execute([$requestId]);
$fileName = $stmt->fetchColumn();

$path = $fileName ? ID_UPLOAD_DIR . '/' . basename($fileName) : null;
if ($path === null || !is_file($path)) {
    http_response_code(404);
    exit('No ID photo was found for this request.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);