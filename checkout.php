
<?php
require_once __DIR__ . '/partials/auth.php';
require_once __DIR__ . '/partials/shop.php';

shop_require_user('checkout.php');
$user = authenticated_user();

$errors = [];
$lines = [];
$total = 0;
$loadError = '';
$placedTotal = null;

$values = [
    'customer_name' => '',
    'customer_phone' => '',
    'delivery_address' => '',
    'city' => '',
    'state' => '',
    'postal_code' => ''
];

try {
    $pdo = database_connection();

    $profile = $pdo->prepare('SELECT name, phone FROM users WHERE id = :id');
    $profile->execute(['id' => (int) $user['id']]);
    $profile = $profile->fetch() ?: [];

    $values['customer_name'] = (string) ($profile['name'] ?? $user['name']);
    $values['customer_phone'] = (string) ($profile['phone'] ?? '');

    $lines = shop_cart_lines($pdo, shop_cart());

    foreach ($lines as $line) {
        if ($line['price'] === null) {
            $loadError = 'One or more products do not have a current price. Remove them from your bag or contact us.';
        } else {
            $total += $line['line_total'];
        }
    }

    $placedCode = $_GET['placed'] ?? '';
    if (!is_string($placedCode)) {
        $placedCode = '';
    }

    if ($placedCode !== '') {
        $confirmation = $pdo->prepare(
            'SELECT order_code, total_amount FROM orders WHERE order_code = :code AND user_id = :user_id'
        );
        $confirmation->execute([
            'code' => $placedCode,
            'user_id' => (int) $user['id']
        ]);

        $placedOrder = $confirmation->fetch() ?: [];
        $placedCode = $placedOrder['order_code'] ?? '';
        $placedTotal = isset($placedOrder['total_amount']) ? (float) $placedOrder['total_amount'] : null;
    }

    if ($lines === [] && $placedCode === '') {
        header('Location: cart.php');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach ($values as $field => $value) {
            $values[$field] = form_value($field);
        }

        if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Your form session expired. Please reload and try again.';
        }

        if (
            !isset($_SESSION['checkout_token']) ||
            !is_string($_POST['checkout_token'] ?? null) ||
            !hash_equals($_SESSION['checkout_token'], $_POST['checkout_token'])
        ) {
            $errors[] = 'This checkout has already been submitted or has expired. Reload the page to try again.';
        }

        if ($loadError !== '') {
            $errors[] = $loadError;
        }

        $limits = [
            'customer_name' => 120,
            'customer_phone' => 30,
            'delivery_address' => 500,
            'city' => 100,
            'state' => 100,
            'postal_code' => 20
        ];

        foreach ($limits as $field => $limit) {
            $label = ucfirst(str_replace('_', ' ', $field));

            if ($values[$field] === '') {
                $errors[] = "$label is required.";
            } elseif (mb_strlen($values[$field], 'UTF-8') > $limit) {
                $errors[] = "$label must be no longer than $limit characters.";
            }
        }

        if ($values['customer_phone'] !== '' && !preg_match('/^\+?[0-9\s().-]{7,29}$/', $values['customer_phone'])) {
            $errors[] = 'Enter a valid mobile number.';
        }

        if (form_value('payment_method') !== 'cod') {
            $errors[] = 'Online payments are not configured yet. Please choose Cash on Delivery.';
        }

        if ($errors === []) {
            try {
                $pdo->beginTransaction();
                $cart = shop_cart();
                $lines = shop_cart_lines($pdo, $cart);
                $totalCents = 0;

                if (count($lines) !== count($cart)) {
                    $errors[] = 'One or more products in your bag are no longer available. Please review your bag.';
                } else {
                    foreach ($lines as &$line) {
                        if ($line['price'] === null) {
                            $errors[] = 'A product in your bag no longer has a price. Please review your bag.';
                            break;
                        }

                        $lineTotalCents = (int) round($line['price'] * 100) * $line['quantity'];
                        $line['line_total'] = $lineTotalCents / 100;
                        $totalCents += $lineTotalCents;
                    }
                    unset($line);
                }

                if ($totalCents > 999999999999) {
                    $errors[] = 'The order total is above the allowed checkout limit. Please contact us for assistance.';
                }

                if ($errors !== []) {
                    $pdo->rollBack();
                } else {
                    $total = $totalCents / 100;

                    $orderCode = 'AUR-' . strtoupper(bin2hex(random_bytes(6)));
                    $checkoutToken = $_SESSION['checkout_token'];

                    $createOrder = $pdo->prepare(
                        'INSERT INTO orders
                        (order_code, checkout_token, user_id, customer_name, customer_phone, delivery_address, city, state, postal_code, total_amount, payment_method, payment_status, order_status)
                        VALUES
                        (:order_code, :checkout_token, :user_id, :customer_name, :customer_phone, :delivery_address, :city, :state, :postal_code, :total_amount, :payment_method, :payment_status, :order_status)'
                    );

                    $createOrder->execute([
                        'order_code' => $orderCode,
                        'checkout_token' => $checkoutToken,
                        'user_id' => (int) $user['id'],
                        'customer_name' => $values['customer_name'],
                        'customer_phone' => $values['customer_phone'],
                        'delivery_address' => $values['delivery_address'],
                        'city' => $values['city'],
                        'state' => $values['state'],
                        'postal_code' => $values['postal_code'],
                        'total_amount' => number_format($total, 2, '.', ''),
                        'payment_method' => 'COD',
                        'payment_status' => 'Pending',
                        'order_status' => 'Pending'
                    ]);

                    $orderId = (int) $pdo->lastInsertId();

                    $addItem = $pdo->prepare(
                        'INSERT INTO order_items
                        (order_id, product_id, product_name, product_image, unit_price, quantity, line_total)
                        VALUES
                        (:order_id, :product_id, :product_name, :product_image, :unit_price, :quantity, :line_total)'
                    );

                    foreach ($lines as $line) {
                        $addItem->execute([
                            'order_id' => $orderId,
                            'product_id' => $line['id'],
                            'product_name' => $line['name'],
                            'product_image' => $line['image'],
                            'unit_price' => number_format($line['price'], 2, '.', ''),
                            'quantity' => $line['quantity'],
                            'line_total' => number_format($line['line_total'], 2, '.', '')
                        ]);
                    }

                    $pdo->commit();
                    unset($_SESSION['cart'], $_SESSION['checkout_token']);

                    header('Location: checkout.php?placed=' . urlencode($orderCode));
                    exit;
                }

            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($exception->getCode() === '23000') {
                    $existingOrder = $pdo->prepare(
                        'SELECT order_code FROM orders WHERE checkout_token = :checkout_token AND user_id = :user_id'
                    );
                    $existingOrder->execute([
                        'checkout_token' => (string) ($_SESSION['checkout_token'] ?? ''),
                        'user_id' => (int) $user['id']
                    ]);
                    $existingOrderCode = $existingOrder->fetchColumn();
                    if (is_string($existingOrderCode)) {
                        unset($_SESSION['cart'], $_SESSION['checkout_token']);
                        header('Location: checkout.php?placed=' . urlencode($existingOrderCode));
                        exit;
                    }

                    error_log('Aurelia checkout duplicate constraint error: ' . $exception->getMessage());
                    $errors[] = 'Your order could not be saved. Please try again later.';
                } else {
                    error_log('Aurelia checkout database error: ' . $exception->getMessage());
                    $errors[] = 'Your order could not be saved. Please try again later.';
                }
            }
        }
    }

    if (!isset($_SESSION['checkout_token'])) {
        $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
    }

} catch (PDOException | RuntimeException $exception) {
    error_log('Aurelia checkout error: ' . $exception->getMessage());
    $loadError = 'Checkout is temporarily unavailable. Check the database setup and try again.';
}

$activePage = 'cart';
$pageTitle = 'Checkout | Aurelia Exports';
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
        <p class="eyebrow">Aurelia Exports · Secure checkout</p>
        <h1>Checkout</h1>

        <?php if (!empty($placedCode)): ?>
            <section class="order-confirmation">
                <span class="confirmation-check" aria-hidden="true">✓</span>
                <p class="eyebrow">ORDER PLACED</p>
                <h2>Thank you for your order.</h2>
                <p>Your order ID is <strong><?= escape_html($placedCode) ?></strong><?= $placedTotal !== null ? ' for <strong>' . shop_format_amount($placedTotal) . '</strong>' : '' ?>. Payment is due on delivery.</p>
                <a class="shop-button" href="orders.php">View My Orders</a>
            </section>

        <?php elseif ($loadError !== '' && $lines === []): ?>
            <div class="shop-alert shop-error" role="alert"><?= escape_html($loadError) ?></div>
            <a class="shop-button" href="cart.php">Return to bag</a>

        <?php else: ?>
            <?php foreach ($errors as $error): ?>
                <div class="shop-alert shop-error" role="alert"><?= escape_html($error) ?></div>
            <?php endforeach; ?>

            <?php if ($loadError !== ''): ?>
                <div class="shop-alert shop-error" role="alert"><?= escape_html($loadError) ?></div>
            <?php endif; ?>

            <div class="shop-layout checkout-layout">
                <section class="shop-card checkout-form-card">
                    <h2>Delivery details</h2>

                    <form method="post" action="checkout.php">
                        <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                        <input type="hidden" name="checkout_token" value="<?= escape_html((string) ($_SESSION['checkout_token'] ?? '')) ?>">

                        <?php
                        $labels = [
                            'customer_name' => ['Customer name', 120],
                            'customer_phone' => ['Mobile number', 30],
                            'delivery_address' => ['Delivery address', 500],
                            'city' => ['City', 100],
                            'state' => ['State', 100],
                            'postal_code' => ['Postal code', 20]
                        ];

                        foreach ($labels as $field => [$label, $limit]):
                        ?>
                            <label class="shop-field" for="<?= escape_html($field) ?>">
                                <?= escape_html($label) ?>
                                <?php if ($field === 'delivery_address'): ?>
                                    <textarea id="<?= escape_html($field) ?>" name="<?= escape_html($field) ?>" rows="3" maxlength="<?= $limit ?>" required><?= escape_html($values[$field]) ?></textarea>
                                <?php else: ?>
                                    <input id="<?= escape_html($field) ?>" name="<?= escape_html($field) ?>" maxlength="<?= $limit ?>" value="<?= escape_html($values[$field]) ?>"<?= $field === 'customer_phone' ? ' type="tel"' : ' type="text"' ?> required>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>

                        <h2 class="payment-heading">Payment method</h2>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="cod" checked>
                            <span><strong>Cash on Delivery (COD)</strong><small>Pay when your order is delivered.</small></span>
                        </label>

                        <label class="payment-option payment-disabled">
                            <input type="radio" name="payment_method" value="online" disabled>
                            <span><strong>Online payment</strong><small>Not configured yet. No payment will be taken online.</small></span>
                        </label>

                        <button class="shop-button shop-button-wide" type="submit"<?= $loadError !== '' ? ' disabled' : '' ?>>Place order · <?= shop_format_amount($total) ?></button>
                    </form>
                </section>

                <aside class="shop-card shop-summary checkout-summary">
                    <h2>Your order</h2>

                    <?php foreach ($lines as $line): ?>
                        <div class="checkout-line">
                            <img src="<?= escape_html($line['image']) ?>" alt="">
                            <span><?= escape_html($line['name']) ?><small>Qty <?= (int) $line['quantity'] ?> <?= escape_html($line['price_unit']) ?></small></span>
                            <strong><?= shop_format_amount((float) ($line['line_total'] ?? 0)) ?></strong>
                        </div>
                    <?php endforeach; ?>

                    <div class="checkout-total">
                        <span>Total · INR</span>
                        <strong><?= shop_format_amount($total) ?></strong>
                    </div>
                    <p>Prices are indicative. Final export pricing, taxes, and delivery charges will be confirmed by our team.</p>
                </aside>
            </div>
        <?php endif; ?>
    </main>

    <?php require __DIR__ . '/partials/site-footer.php'; ?>
</div>
</body>
</html>
