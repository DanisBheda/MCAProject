<?php
require_once __DIR__ . '/partials/auth.php';
require_once __DIR__ . '/partials/database.php';
require_once __DIR__ . '/partials/shop.php';

$next = $_POST['next'] ?? $_GET['next'] ?? '';
if (!in_array($next, ['checkout.php', 'orders.php', 'cart.php'], true)) {
    $next = '';
}

$isModalLoginRequest = $_SERVER['REQUEST_METHOD'] === 'POST'
    && form_value('modal_login') === '1'
    && strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

if (!$isModalLoginRequest) {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $redirect = 'index.php?login=1';
        if ($next !== '') {
            $redirect .= '&next=' . urlencode($next);
        }
        header('Location: ' . $redirect);
        exit;
    }

    http_response_code(400);
    exit('Invalid login request.');
}

if (authenticated_user() !== null) {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'redirect' => $next ?: 'index.php']);
    exit;
}

$errors = [];
$accountDisabled = false;
$email = form_value('email');
$password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
    $errors[] = 'Please reload the page and try again.';
} elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Enter a valid email address.';
} elseif ($password === '') {
    $errors[] = 'Password is required.';
} else {
    try {
        $pdo = database_connection();
        ensure_user_status_column($pdo);

        $loginQuery = $pdo->prepare(
            'SELECT id, name, email, password, is_active FROM users WHERE email = :email LIMIT 1'
        );
        $loginQuery->execute(['email' => strtolower($email)]);
        $user = $loginQuery->fetch();

        if ($user && $password === $user['password']) {
            if ((int) $user['is_active'] !== 1) {
                $accountDisabled = true;
                $errors[] = 'Your account has been disabled. Please contact Aurelia Exports.';
            } else {
                session_regenerate_id(true);

                $_SESSION['auth_user'] = [
                    'id' => (int) $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email']
                ];

                unset($_SESSION['csrf_token']);

                $shopRedirect = shop_apply_pending_cart($pdo);
                $redirectUrl = $shopRedirect ?? ($next ?: 'index.php');
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'redirect' => $redirectUrl]);
                exit;
            }
        }

        if (!$accountDisabled) {
            $errors[] = 'Email or password is incorrect.';
        }
    } catch (PDOException $exception) {
        $errors[] = 'Unable to log in. Please try again.';
    } catch (RuntimeException $exception) {
        $errors[] = 'Unable to log in. Please try again.';
    }
}

http_response_code($accountDisabled ? 403 : 422);
header('Content-Type: application/json');
echo json_encode([
    'success' => false,
    'errors' => $errors ?: ['Login failed. Please try again.']
]);
