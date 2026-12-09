
<?php
require_once __DIR__ . '/partials/auth.php';
require_once __DIR__ . '/partials/shop.php';

$errors = [];

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check the form security token
    if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Your form session expired. Please reload and try again.';
    } else {
        $action = form_value('action');
        $productId = form_value('product_id');
        $cart = shop_cart();

        // Add product or buy it immediately
        if ($action === 'add' || $action === 'buy_now') {

            $quantity = 0;

            if (isset($_POST['quantity']) && is_string($_POST['quantity']) && ctype_digit($_POST['quantity'])) {
                $quantity = (int) $_POST['quantity'];
            }

            // Find the requested product
            $catalog = [];

            foreach (shop_products() as $product) {
                $catalog[(string) ($product['id'] ?? '')] = $product;
            }

            // Check product and quantity
            if ($quantity < 1 || $quantity > 99 || !isset($catalog[$productId])) {
                $errors[] = 'Choose a valid product quantity.';
            } elseif (authenticated_user() === null) {

                // Save the product and continue after login
                $_SESSION['pending_cart_item'] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'redirect_to' => $action === 'buy_now' ? 'checkout.php' : 'cart.php'
                ];

                header('Location: index.php?login=1&next=' . ($action === 'buy_now' ? 'checkout.php' : 'cart.php'));
                exit;

            } else {
                // Add the product to the cart
                $cart[$productId] = min(99, ($cart[$productId] ?? 0) + $quantity);
                $_SESSION['cart'] = $cart;

                if ($action === 'buy_now') {
                    header('Location: checkout.php');
                    exit;
                }

                $_SESSION['shop_flash'] = 'The product was added to your shopping bag.';
                header('Location: cart.php');
                exit;
            }

        // Update product quantity
        } elseif ($action === 'update' && isset($cart[$productId])) {

            shop_require_user('cart.php');

            $quantity = 0;

            if (isset($_POST['quantity']) && is_string($_POST['quantity']) && ctype_digit($_POST['quantity'])) {
                $quantity = (int) $_POST['quantity'];
            }

            if ($quantity < 1 || $quantity > 99) {
                $errors[] = 'Quantity must be between 1 and 99.';
            } else {
                $cart[$productId] = $quantity;
                $_SESSION['cart'] = $cart;

                header('Location: cart.php');
                exit;
            }

        // Remove product from cart
        } elseif ($action === 'remove' && isset($cart[$productId])) {

            shop_require_user('cart.php');

            unset($cart[$productId]);
            $_SESSION['cart'] = $cart;

            header('Location: cart.php');
            exit;
        }
    }
}

// Require login before displaying the cart
shop_require_user('cart.php');

$cart = shop_cart();
$lines = [];
$total = 0.0;
$loadError = '';

// Load cart products and calculate total
try {
    $pdo = database_connection();
    $lines = shop_cart_lines($pdo, $cart);

    foreach ($lines as $line) {
        if ($line['line_total'] !== null) {
            $total += $line['line_total'];
        }
    }

} catch (PDOException | RuntimeException $exception) {
    error_log('Aurelia shopping bag error: ' . $exception->getMessage());
    $loadError = 'The shopping bag is temporarily unavailable. Check the database setup and try again.';
}

// Get and clear the success message
$flash = '';

if (isset($_SESSION['shop_flash']) && is_string($_SESSION['shop_flash'])) {
    $flash = $_SESSION['shop_flash'];
}

unset($_SESSION['shop_flash']);

$activePage = 'cart';
$pageTitle = 'Shopping bag | Aurelia Exports';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escape_html($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v=10">
</head>
<body>
<div class="page-shell">
    <?php require __DIR__ . '/partials/site-header.php'; ?>

    <main class="shop-page">
        <p class="eyebrow">Aurelia Exports · Shopping bag</p>
        <h1>Your shopping bag</h1>
        <p class="shop-intro">Review quantities and current prices before checkout.</p>

        <?php if ($flash !== ''): ?>
            <div class="shop-alert shop-success" role="status">
                <?= escape_html($flash) ?>
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="shop-alert shop-error" role="alert">
                <?= escape_html($error) ?>
            </div>
        <?php endforeach; ?>

        <?php if ($loadError !== ''): ?>
            <div class="shop-alert shop-error" role="alert">
                <?= escape_html($loadError) ?>
            </div>
        <?php endif; ?>

        <?php if ($lines === [] && $loadError === ''): ?>

            <section class="shop-empty">
                <h2>Your bag is empty</h2>
                <p>Explore the catalog and add products to begin an order.</p>
                <a class="shop-button" href="products.php">Browse products</a>
            </section>

        <?php else: ?>

            <div class="shop-layout">
                <section class="shop-card">

                    <?php foreach ($lines as $line): ?>
                        <article class="cart-line">

                            <img src="<?= escape_html($line['image']) ?>" alt="<?= escape_html($line['name']) ?>">

                            <div class="cart-line-info">
                                <span class="shop-muted"><?= escape_html($line['category']) ?></span>
                                <h2><?= escape_html($line['name']) ?></h2>

                                <?php if ($line['price'] === null): ?>
                                    <p class="shop-unavailable">Price not set yet. Please contact us or check back later.</p>
                                <?php else: ?>
                                    <p><?= shop_format_amount($line['price']) ?> / <?= escape_html($line['price_unit']) ?></p>
                                <?php endif; ?>

                                <div class="cart-line-actions">

                                    <?php if ($line['price'] !== null): ?>
                                        <form method="post" action="cart.php" class="quantity-form">
                                            <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="product_id" value="<?= escape_html($line['id']) ?>">

                                            <label for="quantity-<?= escape_html($line['id']) ?>">Qty (<?= escape_html($line['price_unit']) ?>)</label>
                                            <input id="quantity-<?= escape_html($line['id']) ?>" type="number" name="quantity" min="1" max="99" value="<?= (int) $line['quantity'] ?>">

                                            <button class="shop-text-button" type="submit">Update</button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="post" action="cart.php">
                                        <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?= escape_html($line['id']) ?>">

                                        <button class="shop-text-button" type="submit">Remove</button>
                                    </form>

                                </div>
                            </div>

                            <strong class="cart-line-total">
                                <?= $line['line_total'] === null ? '—' : shop_format_amount($line['line_total']) ?>
                            </strong>

                        </article>
                    <?php endforeach; ?>

                </section>

                <aside class="shop-card shop-summary">
                    <h2>Order summary</h2>

                    <div>
                        <span>Items</span>
                        <strong><?= count($lines) ?></strong>
                    </div>

                    <div>
                        <span>Subtotal</span>
                        <strong><?= shop_format_amount($total) ?></strong>
                    </div>

                    <p>Prices are indicative. Final export pricing and delivery charges will be confirmed by our team.</p>

                    <?php
                    $hasUnavailable = false;

                    foreach ($lines as $line) {
                        if ($line['price'] === null) {
                            $hasUnavailable = true;
                            break;
                        }
                    }
                    ?>

                    <?php if (!$hasUnavailable && $lines !== []): ?>
                        <a class="shop-button shop-button-wide" href="checkout.php">Proceed to checkout</a>
                    <?php else: ?>
                        <button class="shop-button shop-button-wide" type="button" disabled>Price needed to checkout</button>
                    <?php endif; ?>

                </aside>
            </div>

        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/partials/site-footer.php'; ?>
</div>
</body>
</html>
