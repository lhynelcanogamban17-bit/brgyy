<?php
require_once __DIR__ . '/functions.php';

if (!empty($_SESSION['staff_id'])) {
    go('/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM staff WHERE username = ?');
    $stmt->execute([$username]);
    $staff = $stmt->fetch();

    if ($staff && password_verify($password, $staff['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['staff_id']   = (int)$staff['id'];
        $_SESSION['staff_name'] = $staff['full_name'];
        go('/dashboard.php');
    }

    $error = 'Wrong username or password.';
}

$pageTitle = 'Staff Login';
require_once __DIR__ . '/header.php';
?>
<section class="card narrow">
    <h1>Staff Login</h1>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <label>Username
            <input type="text" name="username" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="btn">Login</button>
    </form>
    <p class="hint"><a href="<?= BASE_URL ?>/index.php">Back to welcome page</a></p>
</section>
<?php require_once __DIR__ . '/footer.php'; ?><?php
require_once __DIR__ . '/functions.php';

if (!empty($_SESSION['staff_id'])) {
    go('/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = db()->prepare('SELECT * FROM staff WHERE username = ?');
    $stmt->execute([$username]);
    $staff = $stmt->fetch();

    if ($staff && password_verify($password, $staff['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['staff_id']   = (int)$staff['id'];
        $_SESSION['staff_name'] = $staff['full_name'];
        go('/dashboard.php');
    }

    $error = 'Wrong username or password.';
}

$pageTitle = 'sLogin';
require_once __DIR__ . '/header.php';
?>
<section class="card narrow">
    <h1>Staff Login</h1>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="post">
        <label>Username
            <input type="text" name="username" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="btn">Login</button>
    </form>
    <p class="hint"><a href="<?= BASE_URL ?>/index.php">Back to welcome page</a></p>
</section>
<?php require_once __DIR__ . '/footer.php'; ?>