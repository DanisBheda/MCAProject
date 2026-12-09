<?php
require_once __DIR__ . '/auth.php';
$activePage = $activePage ?? '';
$signedInUser = authenticated_user();
$loginNext = is_string($_GET['next'] ?? null) ? $_GET['next'] : '';
if (!in_array($loginNext, ['checkout.php', 'orders.php', 'cart.php'], true)) {
    $loginNext = '';
}
$loginSuccessMessage = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);
?>
<header class="site-header">
    <a class="brand" href="index.php" aria-label="Aurelia Exports home">
        <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
        <span>
            <strong>AURELIA</strong>
            <small>EXPORTS</small>
        </span>
    </a>
    <nav class="main-nav" aria-label="Main navigation">
        <a href="index.php"<?= $activePage === 'home' ? ' aria-current="page"' : '' ?>>Home</a>
        <a href="products.php"<?= $activePage === 'products' ? ' aria-current="page"' : '' ?>>Products</a>
        <a href="about.php"<?= $activePage === 'about' ? ' aria-current="page"' : '' ?>>About us</a>
        <a href="contact.php"<?= $activePage === 'contact' ? ' aria-current="page"' : '' ?>>Contact</a>
        <a class="nav-orders" href="orders.php"<?= $activePage === 'orders' ? ' aria-current="page"' : '' ?>><svg width="18" height="18" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 7.5h14l1 13H4l1-13Z"></path><path d="M9 8V6a3 3 0 0 1 6 0v2"></path></svg><span>My Orders</span></a>
        <a class="nav-cart" href="cart.php"<?= $activePage === 'cart' ? ' aria-current="page"' : '' ?>><svg width="18" height="18" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 7.5h14l1 13H4l1-13Z"></path><path d="M9 8V6a3 3 0 0 1 6 0v2"></path></svg><span>My Bag</span></a>
        <?php if ($signedInUser !== null): ?>
            <span class="nav-welcome">Hi, <?= escape_html((string) $signedInUser['name']) ?></span>
            <form class="nav-logout" method="post" action="logout.php">
                <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                <button type="submit">Log out</button>
            </form>
        <?php else: ?>
            <button class="nav-account nav-register" type="button" data-bs-toggle="modal" data-bs-target="#loginModal">Log in</button>
        <?php endif; ?>
        <a class="nav-cta" href="contact.php#inquiry">Request a quote <span aria-hidden="true">↗</span></a>
    </nav>
</header>
<?php if ($signedInUser === null): ?>
<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="loginModalTitle">Log in to Aurelia</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" id="loginModalError" role="alert"></div>
                <form id="loginModalForm" method="post" action="login-handler.php">
                    <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                    <input type="hidden" name="modal_login" value="1">
                    <input type="hidden" name="next" value="<?= escape_html($loginNext) ?>">
                    <div class="mb-3">
                        <label class="form-label" for="loginModalEmail">Email</label>
                        <input class="form-control" type="email" id="loginModalEmail" name="email" autocomplete="email" maxlength="254" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="loginModalPassword">Password</label>
                        <input class="form-control" type="password" id="loginModalPassword" name="password" autocomplete="current-password" maxlength="72" required>
                    </div>
                    <?php if (is_string($loginSuccessMessage) && $loginSuccessMessage !== ''): ?>
                        <div class="alert alert-success" role="status"><?= escape_html($loginSuccessMessage) ?></div>
                    <?php endif; ?>
                    <button class="btn btn-success w-100" type="submit">Log in</button>
                </form>
                <p class="mb-0 mt-3 text-center">New here? <a href="register.php">Create an account</a></p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>