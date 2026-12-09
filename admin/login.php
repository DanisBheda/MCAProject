<?php
require_once dirname(__DIR__) . '/partials/admin-auth.php';

if (admin_is_authenticated()) {
    admin_redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = form_value('username');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your form session expired. Please reload and try again.';
    } else {
        $configuredUsername = getenv('AURELIA_ADMIN_USERNAME') ?: 'admin';
        $configuredHash = getenv('AURELIA_ADMIN_PASSWORD_HASH');
        $validPassword = $configuredHash !== false && $configuredHash !== ''
            ? password_verify($password, $configuredHash)
            : hash_equals('1234', $password);

        if (hash_equals($configuredUsername, $username) && $validPassword) {
            session_regenerate_id(true);
            $_SESSION['admin_authenticated'] = true;
            unset($_SESSION['csrf_token']);
            admin_redirect('dashboard.php');
        }

        $error = 'Username or password is incorrect.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin login | Aurelia Exports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/admin.css?v=3">
</head>
<body class="admin-login-body">
    <main class="admin-login-card">
        <a class="admin-brand login-brand" href="../index.php">
            <span class="admin-brand-mark">A</span>
            <span><strong>AURELIA</strong><small>ADMINISTRATION</small></span>
        </a>
        <p class="admin-overline">SECURE AREA</p>
        <h1>Admin sign in</h1>
        <p class="text-secondary">Sign in to manage the Aurelia website.</p>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= escape_html($error) ?></div>
        <?php endif; ?>
        <form method="post" action="login.php">
            <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
            <label class="form-label" for="username">Username</label>
            <input class="form-control mb-3" id="username" name="username" autocomplete="username" required>
            <label class="form-label" for="password">Password</label>
            <input class="form-control mb-4" id="password" name="password" type="password" autocomplete="current-password" required>
            <button class="btn btn-admin w-100" type="submit">Sign in</button>
        </form>
        <a class="login-back-link" href="../index.php">← Back to website</a>
    </main>
</body>
</html>
