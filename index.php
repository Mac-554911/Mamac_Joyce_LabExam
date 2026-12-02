<?php
declare(strict_types=1);
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/functions.php';

redirect(is_logged_in() ? 'dashboard.php' : 'login.php');
