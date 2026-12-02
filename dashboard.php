<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/functions.php';

$user = current_user();
if (!$user) {
    unset($_SESSION['user_id']);
    redirect('login.php');
}

$alert     = take_flash();
$fullName  = trim($user['first_name'] . ' ' . $user['middle_name'] . ' ' . $user['last_name']);
$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<main class="auth">
    <section class="panel panel--wide" aria-labelledby="title">
        <div class="panel__brand">
            <span>Icezer Services</span>
            <img src="assets/logo.png" alt="Icezer logo" width="53" height="53">
        </div>

        <h1 id="title" class="panel__title gradient-text">Hello, <?= e($user['first_name']) ?>!</h1>
        <p class="panel__subtitle">You are signed in to Icezer Ops.</p>

        <?php render_alert($alert); ?>

        <dl class="details">
            <div><dt>Full name</dt><dd><?= e($fullName) ?></dd></div>
            <div><dt>Username</dt><dd><?= e($user['username']) ?></dd></div>
            <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
            <div><dt>Contact number</dt><dd><?= e($user['contact']) ?></dd></div>
            <div><dt>Home address</dt><dd><?= e($user['address']) ?></dd></div>
            <div><dt>Member since</dt><dd><?= e($user['created_at']) ?> (UTC)</dd></div>
        </dl>

        <form method="post" action="logout.php" class="btn-row">
            <?= csrf_field() ?>
            <button type="submit" class="btn">Sign Out</button>
        </form>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
