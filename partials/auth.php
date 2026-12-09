<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookieParams['path'],
        'domain' => $cookieParams['domain'],
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function escape_html(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function is_valid_csrf_token($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function authenticated_user(): ?array
{
    if (!isset($_SESSION['auth_user']) || !is_array($_SESSION['auth_user'])) {
        return null;
    }

    $user = $_SESSION['auth_user'];
    if (!isset($user['id']) || !is_numeric($user['id'])) {
        header('Location: account-disabled.php');
        exit;
    }

    require_once __DIR__ . '/database.php';
    try {
        $pdo = database_connection();
        ensure_user_status_column($pdo);
        $query = $pdo->prepare(
            'SELECT is_active FROM users WHERE id = :id LIMIT 1'
        );
        $query->execute(['id' => (int) $user['id']]);
        $isActive = $query->fetchColumn();
    } catch (PDOException $exception) {
        error_log('Aurelia account status verification failed: ' . $exception->getMessage());
        http_response_code(503);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('Your account status could not be verified. Please try again later.');
    }

    if ($isActive === false || (int) $isActive !== 1) {
        header('Location: account-disabled.php');
        exit;
    }

    return $user;
}

function form_value(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
}
