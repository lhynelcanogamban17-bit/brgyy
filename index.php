<?php
require_once __DIR__ . '/functions.php';

$pageTitle = 'Welcome';
require_once __DIR__ . '/header.php';
?>
<div class="welcome-wrap">

    <!-- Buttons outside, on the left -->
    <div class="side-menu">
        <a class="big-btn" href="<?= BASE_URL ?>/request.php">Request a Document</a>
        <a class="big-btn" href="<?= BASE_URL ?>/how.php">How It Works</a>
        <a class="big-btn" href="<?= BASE_URL ?>/check.php">Check My Request</a>
    </div>

    <!-- Hero card -->
    <section class="hero">
        <h1>Welcome to <?= e(BARANGAY_NAME) ?></h1>
        <p>Request your barangay document online and book an appointment.<br>
           Then visit the BRGY. hall on your appointment date to claim it.</p>

        <div class="menu">
            <a class="big-btn secondary" href="<?= BASE_URL ?>/login.php">Staff Login</a>
        </div>
    </section>

</div>
<?php require_once __DIR__ . '/footer.php'; ?>