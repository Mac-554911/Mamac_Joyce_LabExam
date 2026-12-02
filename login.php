<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

const DUMMY_HASH = '$2y$10$3oWEgXW87TCV22SXBU0SY.niiL9TTXN5z08KJlTPefdYObgFFiPx2';

$values      = ['username' => ''];
$errors      = [];       
$formAlert   = null;     
$badLogin    = false;    

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['username'] = post('username');
    $password           = post_raw('password');

    if (!csrf_valid()) {
        $formAlert = ['type' => 'error', 'message' => 'Your session expired. Please try again.'];
    } else {
        if ($values['username'] === '') {
            $errors['username'] = 'Username is required.';
        }
        if ($password === '') {
            $errors['password'] = 'Password is required.';
        }

        // 2) Check the credentials
        if (!$errors) {
            $user = find_user_by_username($values['username']);

            if (password_verify($password, $user['password_hash'] ?? DUMMY_HASH) && $user) {
                session_regenerate_id(true);           // prevents session fixation
                $_SESSION['user_id'] = (int) $user['id'];
                flash('success', 'Welcome back, ' . $user['first_name'] . '!');
                redirect('dashboard.php');
            }

            $badLogin = true;
            $errors   = ['username' => '', 'password' => ''];
        }
    }
}

$alert     = $formAlert ?? take_flash();
$pageTitle = 'Sign In';
require __DIR__ . '/includes/header.php';
?>
<main class="auth auth--login">

    <section class="hero" aria-hidden="true">
        <img src="assets/illustration.png" alt="" width="512" height="512">
        <p class="hero__title gradient-text">Icezer Ops</p>
    </section>

    <section class="panel" aria-labelledby="title">
        <div class="panel__brand">
            <span>Icezer Services</span>
            <img src="assets/logo.png" alt="Icezer logo" width="53" height="53">
        </div>

        <h1 id="title" class="panel__title panel__title--xl gradient-text">Welcome!</h1>

        <?php render_alert($alert); ?>
        <div id="notice" class="alert alert--info" role="status" hidden></div>

        <form method="post" action="login.php" novalidate>
            <?= csrf_field() ?>

            <?php
            render_field([
                'name' => 'username', 'label' => 'Username', 'placeholder' => 'username_01...',
                'autocomplete' => 'username', 'maxlength' => 20,
            ], $values, $errors);

            render_field([
                'name' => 'password', 'label' => 'Password', 'type' => 'password',
                'placeholder' => '••••••••••', 'autocomplete' => 'current-password', 'maxlength' => 64,
            ], $values, $errors);
            ?>

            <div class="login-meta">
                <p class="form-error" role="alert"<?= $badLogin ? '' : ' hidden' ?>>
                    Invalid username or password. Please try again.
                </p>
                <a href="#" class="muted-link" data-notice="Password reset isn't available yet. Please contact your administrator.">Forgot Password?</a>
            </div>

            <div class="btn-row">
                <button type="submit" class="btn"><?= $badLogin ? 'Try Again' : 'Sign In' ?></button>
            </div>
        </form>

        <p class="switch">Don’t have an account yet? <a href="register.php">CLICK HERE</a></p>
    </section>

</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
