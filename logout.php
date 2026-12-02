<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    $_SESSION = [];
    session_regenerate_id(true);
    flash('info', 'You have been signed out.');
    redirect('login.php');
}

redirect(is_logged_in() ? 'dashboard.php' : 'login.php');
