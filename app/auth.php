<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function is_admin_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['admin_authenticated']) && $_SESSION['admin_authenticated'] === true;
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        redirect('/admin/login.php');
    }
}

function attempt_admin_login(string $username, string $password): bool
{
    start_secure_session();

    $expectedUser = getenv('ADMIN_USERNAME') ?: '';
    $expectedHash = getenv('ADMIN_PASSWORD_HASH') ?: '';

    if ($expectedUser === '' || $expectedHash === '') {
        return false;
    }

    $userOk = hash_equals($expectedUser, trim($username));
    $passOk = password_verify($password, $expectedHash);

    if ($userOk && $passOk) {
        session_regenerate_id(true);
        $_SESSION['admin_authenticated'] = true;
        $_SESSION['admin_username'] = $expectedUser;
        $_SESSION['admin_login_at'] = time();
        // Nouveau jeton CSRF après authentification
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return true;
    }

    return false;
}

function logout_admin(): void
{
    start_secure_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}
