<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/auth.php';
require_once __DIR__ . '/../app/bootstrap.php';

start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/login.php');
}

$token = $_POST['csrf_token'] ?? '';
if (verify_csrf_token(is_string($token) ? $token : null)) {
    logout_admin();
}

redirect('/admin/login.php');
