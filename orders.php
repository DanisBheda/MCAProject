<?php
require_once __DIR__ . '/partials/auth.php';
require_once __DIR__ . '/partials/shop.php';
shop_require_user('orders.php');
$user = authenticated_user();
$errors = [];
$order = null;
$items = [];
$orders = [];
$orderCode = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';

try {
    $pdo = database_connection();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Your form session expired. Please reload and try again.';
        } else {
            $cancelCode = form_value('order_code');
            $cancel = $pdo->prepare(
                "UPDATE orders SET order_status = 'Cancelled'
                 WHERE order_code = :order_code AND user_id = :user_id
                   AND order_status IN ('Pending', 'Confirmed')"
            );
            $cancel->execute(['order_code' => $cancelCode, 'user_id' => (int) $user['id']]);
            if ($cancel->rowCount() > 0) {
                $_SESSION['shop_flash'] = 'Your order was cancelled.';
                header('Location: orders.php?id=' . urlencode($cancelCode));
                exit;
            }
            $errors[] = 'This order can no longer be cancelled.';
            $orderCode = $cancelCode;
        }
    }

    if ($orderCode !== '') {
        $findOrder = $pdo->prepare(
            'SELECT id, order_code, customer_name, customer_phone, delivery_address, city, state, postal_code,
                    total_amount, payment_method, payment_status, order_status, created_at
             FROM orders WHERE order_code = :order_code AND user_id = :user_id'
        );
        $findOrder->execute(['order_code' => $orderCode, 'user_id' => (int) $user['id']]);
        $order = $findOrder->fetch() ?: null;
        if ($order !== null) {
            $findItems = $pdo->prepare(
                'SELECT product_id, product_name, product_image, unit_price, quantity, line_total
                 FROM order_items WHERE order_id = :order_id ORDER BY id'
            );
            $findItems->execute(['order_id' => (int) $order['id']]);
            $items = $findItems->fetchAll();
        }
    } else {
        $findOrders = $pdo->prepare(
            'SELECT o.id, o.order_code, o.total_amount, o.payment_method, o.payment_status,
                    o.order_status, o.created_at, COUNT(i.id) AS item_count,
                    COALESCE(SUM(i.quantity), 0) AS unit_count
             FROM orders o LEFT JOIN order_items i ON i.order_id = o.id
             WHERE o.user_id = :user_id
             GROUP BY o.id ORDER BY o.created_at DESC'
        );
        $findOrders->execute(['user_id' => (int) $user['id']]);
        $orders = $findOrders->fetchAll();
    }
} catch (PDOException $exception) {
    error_log('Aurelia My Orders database error: ' . $exception->getMessage());
    $errors[] = 'Your orders could not be loaded. Check the database setup and try again.';
}

$flash = isset($_SESSION['shop_flash']) && is_string($_SESSION['shop_flash']) ? $_SESSION['shop_flash'] : '';
unset($_SESSION['shop_flash']);
$activePage = 'orders';
$pageTitle = 'My Orders | Aurelia Exports';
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
        <p class="eyebrow">Aurelia Exports · Buyer desk</p>
        <h1><?= $order !== null ? 'Order details' : 'My Orders' ?></h1>
        <?php if ($flash !== ''): ?><div class="shop-alert shop-success" role="status"><?= escape_html($flash) ?></div><?php endif; ?>
        <?php foreach ($errors as $error): ?><div class="shop-alert shop-error" role="alert"><?= escape_html($error) ?></div><?php endforeach; ?>

        <?php if ($orderCode !== '' && $order === null): ?>
            <section class="shop-empty"><h2>Order not found</h2><p>This order does not exist or is not linked to your account.</p><a class="shop-button" href="orders.php">Back to My Orders</a></section>
        <?php elseif ($order !== null): ?>
            <section class="shop-card order-detail-card">
                <div class="order-title-row">
                    <div><span class="shop-muted">Order ID</span><h2><?= escape_html($order['order_code']) ?></h2></div>
                    <span class="order-status"><?= escape_html($order['order_status']) ?></span>
                </div>
                <p class="shop-muted">Placed <?= escape_html(date('M j, Y · g:i a', strtotime($order['created_at']))) ?></p>
                <div class="order-item-list">
                    <?php foreach ($items as $item): ?>
                        <article class="order-item">
                            <img src="<?= escape_html($item['product_image']) ?>" alt="<?= escape_html($item['product_name']) ?>">
                            <div><strong><?= escape_html($item['product_name']) ?></strong><small><?= (int) $item['quantity'] ?> × <?= shop_format_amount((float) $item['unit_price']) ?></small></div>
                            <strong><?= shop_format_amount((float) $item['line_total']) ?></strong>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div class="order-information-grid">
                    <div><h3>Delivery to</h3><p><?= escape_html($order['customer_name']) ?><br><?= escape_html($order['customer_phone']) ?><br><?= nl2br(escape_html($order['delivery_address'])) ?><br><?= escape_html($order['city']) ?>, <?= escape_html($order['state']) ?> <?= escape_html($order['postal_code']) ?></p></div>
                    <div><h3>Payment</h3><p><?= escape_html($order['payment_method']) ?> · <?= escape_html($order['payment_status']) ?></p><h3>Order total</h3><strong><?= shop_format_amount((float) $order['total_amount']) ?></strong></div>
                </div>
                <?php if (in_array($order['order_status'], ['Pending', 'Confirmed'], true)): ?>
                    <form class="cancel-order-form" method="post" action="orders.php?id=<?= urlencode($order['order_code']) ?>" onsubmit="return confirm('Cancel this order?');">
                        <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                        <input type="hidden" name="order_code" value="<?= escape_html($order['order_code']) ?>">
                        <button class="shop-outline-button shop-danger-button" type="submit">Cancel order</button>
                    </form>
                <?php endif; ?>
            </section>
            <a class="shop-back-link" href="orders.php">← Back to My Orders</a>
        <?php else: ?>
            <section class="shop-card orders-table-card">
                <?php if ($orders === []): ?>
                    <div class="shop-empty"><h2>No orders yet</h2><p>Your placed orders will appear here.</p><a class="shop-button" href="products.php">Browse products</a></div>
                <?php else: ?>
                    <div class="orders-list">
                    <?php foreach ($orders as $item): ?>
                        <a class="order-list-row" href="orders.php?id=<?= urlencode($item['order_code']) ?>">
                            <span><small>ORDER ID</small><strong><?= escape_html($item['order_code']) ?></strong></span>
                            <span><small>ITEMS</small><strong><?= (int) $item['unit_count'] ?></strong></span>
                            <span><small>TOTAL</small><strong><?= shop_format_amount((float) $item['total_amount']) ?></strong></span>
                            <span><small>PAYMENT</small><strong><?= escape_html($item['payment_method']) ?> · <?= escape_html($item['payment_status']) ?></strong></span>
                            <span><small>ORDER DATE</small><strong><?= escape_html(date('M j, Y', strtotime($item['created_at']))) ?></strong></span>
                            <span><small>STATUS</small><strong class="order-status-text"><?= escape_html($item['order_status']) ?></strong></span>
                        </a>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>
    <?php require __DIR__ . '/partials/site-footer.php'; ?>
</div>
</body>
</html>
