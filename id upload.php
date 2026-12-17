<?php
/**
 * id_upload.php - checks and stores the ID photo attached to a request.
 * Photos are saved in a private folder (not the public web folder) under random
 * names, and are only shown to barangay staff through view_id_photo.php.
 */

/** Types of ID a resident can show. The keys are stored in the database. */
const ID_TYPES = [
    'PHILSYS'  => 'Philippine National ID (PhilSys)',
    'DRIVERS'  => "Driver's License",
    'PASSPORT' => 'Passport',
    'UMID'     => 'UMID',
    'VOTERS'   => "Voter's ID",
    'POSTAL'   => 'Postal ID',
    'SSS'      => 'SSS ID',
    'PRC'      => 'PRC ID',
    'SENIOR'   => 'Senior Citizen ID',
    'PWD'      => 'PWD ID',
];

/** Accepted image types, and the file extension used when saving them. */
const ALLOWED_ID_MIME = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
];

const MAX_ID_BYTES = 5 * 1024 * 1024;   // 5 MB

// Folder for ID photos. It must be OUTSIDE the public web folder (htdocs).
// With the project in htdocs/<project>, this resolves to <xampp>/private_uploads/id_photos.
// To set it yourself, replace the line with an absolute path, for example:
//   define('ID_UPLOAD_DIR', 'C:/xampp/private_uploads/id_photos');
define('ID_UPLOAD_DIR', 'C:/xampp/private_uploads/id_photos');

/** Returns the problems with the uploaded ID photo. An empty list means it is fine. */
function validate_id_upload(?array $file, string $idType): array
{
    if (!array_key_exists($idType, ID_TYPES)) {
        return ['Please choose the type of ID you are showing.'];
    }
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['Please attach a clear photo of your ID.'];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['The ID photo is too large. The limit is 5 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['The ID photo could not be uploaded. Please try again.'];
    }
    if ($file['size'] > MAX_ID_BYTES) {
        return ['The ID photo is too large. The limit is 5 MB.'];
    }

    // Check the real file content, not the name or the type the browser reports.
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(ALLOWED_ID_MIME[$mime])) {
        return ['The ID photo must be a JPG or PNG image.'];
    }
    if (@getimagesize($file['tmp_name']) === false) {
        return ['The ID photo could not be read. Please upload a clear image.'];
    }
    return [];
}

/** Moves the uploaded photo into the private folder under a random name, and returns that name. */
function store_id_photo(array $file): string
{
    ensure_id_folder();

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = ALLOWED_ID_MIME[$mime] ?? null;
    if ($ext === null || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Rejected ID photo file.');
    }

    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], ID_UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Could not move the ID photo into the private folder.');
    }
    return $name;
}

/** Deletes a stored ID photo (used when the request could not be saved). */
function delete_id_photo(string $name): void
{
    $path = ID_UPLOAD_DIR . '/' . basename($name);
    if (is_file($path)) {
        unlink($path);
    }
}

/** Creates the private folder if needed, and blocks direct web access to it (Apache). */
function ensure_id_folder(): void
{
    if (!is_dir(ID_UPLOAD_DIR) && !mkdir(ID_UPLOAD_DIR, 0750, true)) {
        throw new RuntimeException('Could not create the ID photo folder.');
    }
    $guard = ID_UPLOAD_DIR . '/.htaccess';
    if (!is_file($guard)) {
        file_put_contents($guard, "Require all denied\n");
    }
}