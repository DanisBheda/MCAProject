<?php
$adminPageTitle = $adminPageTitle ?? 'Admin';
$adminActivePage = $adminActivePage ?? '';
$adminFlash = admin_take_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escape_html($adminPageTitle) ?> | Aurelia Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/admin.css?v=3">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="dashboard.php">
            <span class="admin-brand-mark">A</span>
            <span><strong>AURELIA</strong><small>ADMINISTRATION</small></span>
        </a>
        <p class="admin-nav-label">WORKSPACE</p>
        <nav class="admin-nav" aria-label="Admin navigation">
            <a href="dashboard.php"<?= $adminActivePage === 'dashboard' ? ' aria-current="page"' : '' ?>>Dashboard</a>
            <a href="users.php"<?= $adminActivePage === 'users' ? ' aria-current="page"' : '' ?>>Registered users</a>
            <a href="products.php"<?= $adminActivePage === 'products' ? ' aria-current="page"' : '' ?>>Manage products</a>
            <a href="orders.php"<?= $adminActivePage === 'orders' ? ' aria-current="page"' : '' ?>>Customer orders</a>
            <a href="inquiries.php"<?= $adminActivePage === 'inquiries' ? ' aria-current="page"' : '' ?>>Product inquiries</a>
        </nav>
        <a class="admin-view-site" href="../index.php">View website <span aria-hidden="true">↗</span></a>
    </aside>
    <main class="admin-main">
        <header class="admin-topbar">
            <div>
                <span class="admin-overline">AURELIA EXPORTS</span>
                <h1><?= escape_html($adminPageTitle) ?></h1>
            </div>
            <form method="post" action="logout.php">
                <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                <button class="btn btn-outline-secondary" type="submit">Log out</button>
            </form>
        </header>
        <?php if ($adminFlash !== null): ?>
            <div class="alert alert-<?= escape_html($adminFlash['type'] === 'success' ? 'success' : 'danger') ?>" role="status">
                <?= escape_html($adminFlash['message']) ?>
            </div>
        <?php endif; ?>
