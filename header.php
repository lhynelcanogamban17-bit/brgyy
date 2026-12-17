<?php
// Shared header: top bar, sidebar menu, and the opening of the main content area.
// Each page sets $pageTitle before including this file.
$pageTitle = $pageTitle ?? 'Barangay Document Request System';
$staffName = $_SESSION['staff_name'] ?? null;
$flash     = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// Highlight the current page in the sidebar (view.php belongs to Track Requests)
$current = basename($_SERVER['PHP_SELF']);
if ($current === 'view.php') {
    $current = 'dashboard.php';
}

// Sidebar menu: [page file, label]
$menu = [
    ['index.php', 'Home'],
    ['request.php', 'Request a Document'],
    ['how.php', 'How It Works'],
];
if ($staffName) {
    $menu[] = ['dashboard.php', 'Track Requests'];
} else {
    $menu[] = ['login.php', 'Login'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(BARANGAY_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/new.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="<?= BASE_URL ?>/index.php"> <img class="brand-logo" src="<?= BASE_URL ?>/bg.png" alt="Barangay logo"><?= e(BARANGAY_NAME) ?> Document Requests</a>
    <div class="topbar-right">
        <?php if ($staffName): ?>
            <span>Signed in as <?= e($staffName) ?></span>
            <a href="<?= BASE_URL ?>/logout.php">Logout</a>
        <?php endif; ?>
    </div>
</header>

<div class="page-layout">
    <aside class="sidebar">
        <h3><?= $staffName ? 'STAFF MENU' : 'MENU' ?></h3>
        <nav>
            <?php foreach ($menu as [$file, $label]): ?>
                <a href="<?= BASE_URL ?>/<?= e($file) ?>" class="<?= $file === $current ? 'active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </aside>

    <main class="container">
<?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>