<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function post(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function post_raw(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? $v : '';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && is_string($_POST['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function render_alert(?array $alert): void
{
    if (!$alert) {
        return;
    }
    $role = $alert['type'] === 'error' ? 'alert' : 'status';
    echo '<div class="alert alert--' . e($alert['type']) . '" role="' . $role . '">'
        . e($alert['message']) . '</div>';
}


function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function find_user_by_username(string $username): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    return $stmt->fetch() ?: null;
}

const NAME_REGEX     = "/^[\p{L}][\p{L}\p{M}\s.'’-]*$/u";
const USERNAME_REGEX = '/^[A-Za-z0-9_]{3,20}$/';

const MSG_NAME     = 'Use 2–50 letters only (spaces, hyphens, apostrophes and periods are allowed).';
const MSG_USERNAME = 'Must be 3–20 characters long. Letters, numbers, and underscores only.';
const MSG_PASSWORD = 'Must be 8–64 characters and include at least one uppercase letter (A-Z), '
                   . 'one lowercase letter (a-z), one number (0-9), and one special character (e.g., !@#$%^&).';

function is_valid_name(string $v, int $min): bool
{
    $len = mb_strlen($v);
    return $len >= $min && $len <= 50 && preg_match(NAME_REGEX, $v) === 1;
}

function is_strong_password(string $p): bool
{
    $len = strlen($p);
    return $len >= 8 && $len <= 64
        && preg_match('/[A-Z]/', $p)
        && preg_match('/[a-z]/', $p)
        && preg_match('/[0-9]/', $p)
        && preg_match('/[^A-Za-z0-9]/', $p);
}

function normalize_ph_mobile(string $v): ?string
{
    $v = preg_replace('/[\s-]+/', '', $v) ?? '';
    if (preg_match('/^(?:\+63|0)(9\d{9})$/', $v, $m)) {
        return '0' . $m[1];
    }
    return null;
}

function validate_registration(array $in): array
{
    $v = [
        'first_name'  => $in['first_name'],
        'middle_name' => $in['middle_name'],
        'last_name'   => $in['last_name'],
        'contact'     => $in['contact'],
        'email'       => strtolower($in['email']),
        'address'     => $in['address'],
        'username'    => $in['username'],
    ];
    $password = $in['password'];
    $confirm  = $in['confirm_password'];
    $errors   = [];

    if ($v['first_name'] === '') {
        $errors['first_name'] = 'First name is required.';
    } elseif (!is_valid_name($v['first_name'], 2)) {
        $errors['first_name'] = MSG_NAME;
    }

    if ($v['middle_name'] !== '' && !is_valid_name($v['middle_name'], 1)) { // optional
        $errors['middle_name'] = MSG_NAME;
    }

    if ($v['last_name'] === '') {
        $errors['last_name'] = 'Last name is required.';
    } elseif (!is_valid_name($v['last_name'], 2)) {
        $errors['last_name'] = MSG_NAME;
    }

    if ($v['contact'] === '') {
        $errors['contact'] = 'Contact number is required.';
    } elseif (($phone = normalize_ph_mobile($v['contact'])) === null) {
        $errors['contact'] = 'Enter a valid mobile number (e.g., 09123456789).';
    } else {
        $v['contact'] = $phone;
    }

    if ($v['email'] === '') {
        $errors['email'] = 'Email address is required.';
    } elseif (strlen($v['email']) > 254 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address (e.g., name@example.com).';
    }

    if ($v['address'] === '') {
        $errors['address'] = 'Home address is required.';
    } elseif (mb_strlen($v['address']) < 5 || mb_strlen($v['address']) > 150) {
        $errors['address'] = 'Address must be 5–150 characters long.';
    }

    if ($v['username'] === '') {
        $errors['username'] = 'Username is required.';
    } elseif (preg_match(USERNAME_REGEX, $v['username']) !== 1) {
        $errors['username'] = 'Invalid username.';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (!is_strong_password($password)) {
        $errors['password'] = 'Invalid Password.';
    }

    if ($confirm === '') {
        $errors['confirm_password'] = 'Please confirm your password.';
    } elseif ($password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
        if (!isset($errors['password'])) {
            $errors['password'] = ''; // highlight both fields, message shown once
        }
    }

    if (!isset($errors['username']) && find_user_by_username($v['username'])) {
        $errors['username'] = 'Username already taken.';
    }
    if (!isset($errors['email'])) {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$v['email']]);
        if ($stmt->fetch()) {
            $errors['email'] = 'This email address is already registered.';
        }
    }

    return [$errors, $v];
}

const ICON_EYE = '<svg class="icon icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5C6.5 5 2.7 9.2 1.5 12c1.2 2.8 5 7 10.5 7s9.3-4.2 10.5-7C21.3 9.2 17.5 5 12 5Zm0 11.5A4.5 4.5 0 1 1 12 7.5a4.5 4.5 0 0 1 0 9Zm0-7a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5Z"/></svg>';
const ICON_EYE_OFF = '<svg class="icon icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="m3.3 2 18.7 18.7-1.4 1.4-3.2-3.2A11.2 11.2 0 0 1 12 19C6.5 19 2.7 14.8 1.5 12c.7-1.6 2-3.4 3.7-4.9L1.9 3.4 3.3 2Zm4.5 6.5A9.7 9.7 0 0 0 3.7 12c1.2 2.2 4.1 5 8.3 5 1.1 0 2.1-.2 3-.6l-2-2a4.5 4.5 0 0 1-5.4-5.4l-.8-.5ZM12 5c5.5 0 9.3 4.2 10.5 7a13 13 0 0 1-2.4 3.6l-1.4-1.4c.8-.8 1.4-1.6 1.7-2.2C19.2 9.8 16.3 7 12 7c-.7 0-1.4.1-2 .3L8.5 5.8C9.6 5.3 10.8 5 12 5Z"/></svg>';
const ICON_INFO = '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16Zm-1-11h2V7h-2v2Zm0 8h2v-6h-2v6Z"/></svg>';

function render_field(array $f, array $values, array $errors): void
{
    $name     = $f['name'];
    $type     = $f['type'] ?? 'text';
    $id       = 'f-' . $name;
    $err      = $errors[$name] ?? null;
    $hasErr   = $err !== null;
    $isPw     = $type === 'password';
    $info     = $f['info'] ?? null;
    $value    = $isPw ? '' : ($values[$name] ?? '');   // never echo passwords back
    $describe = $id . '-error' . ($info ? ' ' . $id . '-info' : '');
    ?>
    <div class="field<?= $hasErr ? ' has-error' : '' ?>" data-field="<?= e($name) ?>">
        <div class="field__head">
            <label for="<?= e($id) ?>"><?= e($f['label']) ?></label>
            <?php if ($info): ?>
                <button type="button" class="info-btn" aria-label="<?= e($f['label']) ?> requirements"><?= ICON_INFO ?></button>
            <?php endif; ?>
        </div>

        <p class="field__error" id="<?= e($id) ?>-error" role="alert"<?= ($err === null || $err === '') ? ' hidden' : '' ?>><?= e((string) $err) ?></p>

        <div class="input-wrap">
            <input class="input" id="<?= e($id) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>"
                   value="<?= e($value) ?>"
                   placeholder="<?= e($f['placeholder'] ?? '') ?>"
                   autocomplete="<?= e($f['autocomplete'] ?? 'off') ?>"
                   <?= isset($f['inputmode']) ? 'inputmode="' . e($f['inputmode']) . '"' : '' ?>
                   maxlength="<?= (int) ($f['maxlength'] ?? 100) ?>"
                   aria-invalid="<?= $hasErr ? 'true' : 'false' ?>"
                   aria-describedby="<?= e($describe) ?>">
            <?php if ($isPw): ?>
                <button type="button" class="toggle-pw" aria-label="Show password" aria-pressed="false">
                    <?= ICON_EYE . ICON_EYE_OFF ?>
                </button>
            <?php endif; ?>
        </div>

        <?php if ($info): ?>
            <div class="bubble" id="<?= e($id) ?>-info" role="tooltip"><?= e($info) ?></div>
        <?php endif; ?>
    </div>
    <?php
}
