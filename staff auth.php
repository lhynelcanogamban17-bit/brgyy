<?php
/**
 * staff_auth.php - staff-only access and form protection for the admin pages.
 * IMPORTANT: the login check uses $_SESSION['staff_id']. Change it to match your staff login.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Stops the page unless a staff member is logged in. */
function require_staff(): void
{
    if (empty($_SESSION['staff_id'])) {
        http_response_code(403);
        exit('Staff login required. Please log in first.');
    }
}

/** A token that every admin form must send back. */
function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf'])) {
        $_SESSION['admin_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['admin_csrf'];
}

/** Stops a form that did not come from the admin pages. */
function admin_check_csrf(): void
{
    $expected = $_SESSION['admin_csrf'] ?? '';
    $given    = (string)($_POST['csrf'] ?? '');
    if ($expected === '' || !hash_equals($expected, $given)) {
        http_response_code(400);
        exit('Your form has expired. Go back, reload the page, and try again.');
    }
}