<?php
require_once dirname(__DIR__) . '/partials/admin-auth.php';
admin_require_login();

$userCount = 0;
$productCount = 0;
$orderCount = null;
$inquiryCount = null;
$loadError = '';
try {
    $pdo = database_connection();
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $productCount = count(admin_read_products());
    $orderCount = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $inquiryCount = (int) $pdo->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
} catch (PDOException | RuntimeException $exception) {
    error_log('Aurelia admin dashboard error: ' . $exception->getMessage());
    $loadError = 'Dashboard data could not be fully loaded. Check the database setup and product catalog.';
}

$adminPageTitle = 'Dashboard';
$adminActivePage = 'dashboard';
require dirname(__DIR__) . '/partials/admin-header.php';
?>
<?php if ($loadError !== ''): ?><div class="alert alert-danger" role="alert"><?= escape_html($loadError) ?></div><?php endif; ?>
<section class="admin-welcome">
    <div><p class="admin-overline">YOUR BUSINESS AT A GLANCE</p><h2>Welcome to your admin workspace.</h2><p>Manage buyer accounts and keep the product catalog up to date.</p></div>
    <span class="welcome-mark" aria-hidden="true">AE</span>
</section>
<section class="admin-stat-grid" aria-label="Website totals">
    <article class="admin-stat-card"><span>Registered users</span><strong><?= $userCount ?></strong><a href="users.php">Manage users <span aria-hidden="true">→</span></a></article>
    <article class="admin-stat-card"><span>Catalog products</span><strong><?= $productCount ?></strong><a href="products.php">Manage products <span aria-hidden="true">→</span></a></article>
    <article class="admin-stat-card"><span>Customer orders</span><strong><?= $orderCount === null ? '—' : $orderCount ?></strong><a href="orders.php">Manage orders <span aria-hidden="true">→</span></a></article>
    <article class="admin-stat-card"><span>Product inquiries</span><strong><?= $inquiryCount === null ? '—' : $inquiryCount ?></strong><a href="inquiries.php">View inquiries <span aria-hidden="true">→</span></a></article>
</section>
<section class="admin-info-card">
    <p class="admin-overline">QUICK START</p>
    <h2>Keep the storefront current</h2>
    <p>Products you add or update are saved to the catalog used by the Home, Products, and product detail pages.</p>
    <a class="btn btn-admin" href="products.php">Open product catalog</a>
</section>
<?php require dirname(__DIR__) . '/partials/admin-footer.php'; ?>
