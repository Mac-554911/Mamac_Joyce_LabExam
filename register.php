<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/functions.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}
const FIELD_STEP = [
    'first_name' => 1, 'middle_name' => 1, 'last_name' => 1,
    'contact'    => 2, 'email'       => 2, 'address'   => 2,
    'username'   => 3, 'password'    => 3, 'confirm_password' => 3,
];

$values = array_fill_keys(
    ['first_name', 'middle_name', 'last_name', 'contact', 'email', 'address', 'username'],
    ''
);
$errors    = [];
$formAlert = null;
$startStep = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = [];
    foreach (['first_name', 'middle_name', 'last_name', 'contact', 'email', 'address', 'username'] as $k) {
        $input[$k] = post($k);
    }
    $input['password']         = post_raw('password');
    $input['confirm_password'] = post_raw('confirm_password');

    if (!csrf_valid()) {
        $values    = array_intersect_key($input, $values);
        $formAlert = ['type' => 'error', 'message' => 'Your session expired. Please try again.'];
        $startStep = 3;
    } else {
        [$errors, $clean] = validate_registration($input);
        $values = $clean;

        if (!$errors) {
            try {
                $stmt = db()->prepare(
                    'INSERT INTO users (first_name, middle_name, last_name, contact, email, address, username, password_hash)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $clean['first_name'], $clean['middle_name'], $clean['last_name'],
                    $clean['contact'], $clean['email'], $clean['address'], $clean['username'],
                    password_hash($input['password'], PASSWORD_DEFAULT),   // never store plain passwords
                ]);

                flash('success', 'Account created successfully! You can now sign in.');
                redirect('login.php');
            } catch (PDOException $e) {
                if ((string) $e->getCode() === '23000') {
                    $errors[str_contains($e->getMessage(), 'email') ? 'email' : 'username'] =
                        str_contains($e->getMessage(), 'email')
                            ? 'This email address is already registered.'
                            : 'Username already taken.';
                } else {
                    throw $e;
                }
            }
        }

        $startStep = $errors ? min(array_map(fn ($f) => FIELD_STEP[$f], array_keys($errors))) : 1;
    }
}

$pageTitle = 'Create an Account';
require __DIR__ . '/includes/header.php';
?>
<main class="auth auth--register">
    <section class="panel panel--register" aria-labelledby="title">

        <h1 id="title" class="panel__title gradient-text">Create an Account</h1>
        <p class="panel__subtitle">Enter your credentials below. [<span id="step-count"><?= $startStep ?></span>/3]</p>

        <?php render_alert($formAlert); ?>

        <form method="post" action="register.php" novalidate id="register-form"
              data-stepper data-start="<?= $startStep ?>">
            <?= csrf_field() ?>

            <fieldset class="step" data-step="1">
                <legend class="sr-only">Step 1 of 3: Your name</legend>
                <?php
                render_field(['name' => 'first_name',  'label' => 'First Name',  'placeholder' => 'Juan', 'autocomplete' => 'given-name',      'maxlength' => 50], $values, $errors);
                render_field(['name' => 'middle_name', 'label' => 'Middle Name', 'placeholder' => 'Dela', 'autocomplete' => 'additional-name', 'maxlength' => 50], $values, $errors);
                render_field(['name' => 'last_name',   'label' => 'Last Name',   'placeholder' => 'Cruz', 'autocomplete' => 'family-name',     'maxlength' => 50], $values, $errors);
                ?>
            </fieldset>

            <fieldset class="step" data-step="2">
                <legend class="sr-only">Step 2 of 3: Contact details</legend>
                <?php
                render_field(['name' => 'contact', 'label' => 'Contact Number', 'type' => 'tel',   'placeholder' => '09123456789', 'autocomplete' => 'tel',            'maxlength' => 16,  'inputmode' => 'tel'], $values, $errors);
                render_field(['name' => 'email',   'label' => 'Email Address',  'type' => 'email', 'placeholder' => 'j.delacruz@gmail.com', 'autocomplete' => 'email', 'maxlength' => 254], $values, $errors);
                render_field(['name' => 'address', 'label' => 'Home Address',                      'placeholder' => 'Tigatto, Davao City', 'autocomplete' => 'street-address', 'maxlength' => 150], $values, $errors);
                ?>
            </fieldset>

            <fieldset class="step" data-step="3">
                <legend class="sr-only">Step 3 of 3: Account</legend>
                <?php
                render_field([
                    'name' => 'username', 'label' => 'Username', 'placeholder' => 'username_01...',
                    'autocomplete' => 'username', 'maxlength' => 20, 'info' => MSG_USERNAME,
                ], $values, $errors);
                render_field([
                    'name' => 'password', 'label' => 'Password', 'type' => 'password', 'placeholder' => '••••••••••',
                    'autocomplete' => 'new-password', 'maxlength' => 64, 'info' => MSG_PASSWORD,
                ], $values, $errors);
                render_field([
                    'name' => 'confirm_password', 'label' => 'Confirm Password', 'type' => 'password',
                    'placeholder' => '••••••••••', 'autocomplete' => 'new-password', 'maxlength' => 64,
                ], $values, $errors);
                ?>
            </fieldset>

            <div class="btn-row">
                <button type="button" class="btn btn--back" id="back-btn" hidden>Back</button>
                <button type="button" class="btn" id="next-btn">Next</button>
                <button type="submit" class="btn" id="submit-btn">Sign Up</button>
            </div>
        </form>

        <p class="switch">Already have an account? <a href="login.php">CLICK HERE</a></p>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
