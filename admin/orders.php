<?php
require_once dirname(__DIR__) . '/partials/admin-auth.php';
admin_require_login();

$errors = [];
$orders = [];
$order = null;
$items = [];
$orderId = isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id']) ? (int) $_GET['id'] : 0;
$validStatuses = ['Pending', 'Confirmed', 'Shipped', 'Delivered', 'Cancelled'];

try {
    $pdo = database_connection();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Your form session expired. Please reload and try again.';
        } else {
            $postedId = form_value('order_id');
            $status = form_value('order_status');
            if (!ctype_digit($postedId) || !in_array($status, $validStatuses, true)) {
                $errors[] = 'Choose a valid order and status.';
            } else {
                $update = $pdo->prepare('UPDATE orders SET order_status = :status WHERE id = :id');
                $update->execute(['status' => $status, 'id' => (int) $postedId]);
                if ($update->rowCount() === 0) {
                    $checkOrder = $pdo->prepare('SELECT order_status FROM orders WHERE id = :id');
                    $checkOrder->execute(['id' => (int) $postedId]);
                    if ($checkOrder->fetchColumn() === false) {
                        $errors[] = 'That order could not be found.';
                    }
                }
                if ($errors === []) {
                    admin_set_flash('success', 'Order status was updated.');
                    admin_redirect('orders.php?id=' . (int) $postedId);
                }
                $orderId = (int) $postedId;
            }
        }
    }

    if ($orderId > 0) {
        $findOrder = $pdo->prepare(
            'SELECT o.id, o.order_code, o.user_id, o.customer_name, o.customer_phone, o.delivery_address,
                    o.city, o.state, o.postal_code, o.total_amount, o.payment_method, o.payment_status,
                    o.order_status, o.created_at, u.email
             FROM orders o LEFT JOIN users u ON u.id = o.user_id
             WHERE o.id = :id'
        );
        $findOrder->execute(['id' => $orderId]);
        $order = $findOrder->fetch() ?: null;
        if ($order !== null) {
            $findItems = $pdo->prepare(
                'SELECT product_name, product_image, unit_price, quantity, line_total
                 FROM order_items WHERE order_id = :order_id ORDER BY id'
            );
            $findItems->execute(['order_id' => $orderId]);
            $items = $findItems->fetchAll();
        }
    } else {
        $orders = $pdo->query(
            'SELECT o.id, o.order_code, o.customer_name, o.customer_phone, o.total_amount, o.payment_method,
                    o.payment_status, o.order_status, o.created_at, COALESCE(SUM(i.quantity), 0) AS unit_count
             FROM orders o LEFT JOIN order_items i ON i.order_id = o.id
             GROUP BY o.id ORDER BY o.created_at DESC'
        )->fetchAll();
    }
} catch (PDOException $exception) {
    error_log('Aurelia admin orders database error: ' . $exception->getMessage());
    $errors[] = 'Orders could not be loaded. Check the database setup and try again.';
}

$adminPageTitle = 'Customer orders';
$adminActivePage = 'orders';
require dirname(__DIR__) . '/partials/admin-header.php';
?>
<?php if ($errors !== []): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= escape_html($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<?php if ($orderId > 0 && $order === null): ?>
    <section class="admin-info-card"><h2>Order not found</h2><a href="orders.php">Back to all orders</a></section>
<?php elseif ($order !== null): ?>
    <section class="admin-info-card">
        <div class="table-heading">
            <div><p class="admin-overline">ORDER DETAILS</p><h2><?= escape_html($order['order_code']) ?></h2></div>
            <span class="count-pill"><?= escape_html($order['order_status']) ?></span>
        </div>
        <div class="row g-4">
            <div class="col-lg-6"><h3 class="admin-subheading">Customer and delivery</h3>
                <p><strong><?= escape_html($order['customer_name']) ?></strong><br>
                    <?= escape_html($order['email'] ?? 'Account removed') ?><br>
                    <?= escape_html($order['customer_phone']) ?><br>
                    <?= nl2br(escape_html($order['delivery_address'])) ?><br>
                    <?= escape_html($order['city']) ?>, <?= escape_html($order['state']) ?> <?= escape_html($order['postal_code']) ?></p>
            </div>
            <div class="col-lg-6"><h3 class="admin-subheading">Payment and order status</h3>
                <p>Method: <strong><?= escape_html($order['payment_method']) ?></strong><br>
                    Payment: <strong><?= escape_html($order['payment_status']) ?></strong><br>
                    Total: <strong>₹<?= escape_html(number_format((float) $order['total_amount'], 2)) ?></strong><br>
                    Placed: <?= escape_html(date('M j, Y · g:i a', strtotime($order['created_at']))) ?></p>
                <form method="post" action="orders.php?id=<?= (int) $order['id'] ?>" class="row g-2 align-items-end">
                    <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                    <div class="col">
                        <label class="form-label" for="order-status">Update status</label>
                        <select class="form-select" id="order-status" name="order_status">
                            <?php foreach ($validStatuses as $status): ?><option value="<?= escape_html($status) ?>"<?= $order['order_status'] === $status ? ' selected' : '' ?>><?= escape_html($status) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-auto"><button class="btn btn-admin" type="submit">Save status</button></div>
                </form>
            </div>
        </div>
    </section>
    <section class="admin-table-card">
        <div class="table-heading"><div><p class="admin-overline">HISTORICAL SNAPSHOT</p><h2>Items ordered</h2></div></div>
        <div class="table-responsive"><table class="table align-middle admin-table">
            <thead><tr><th>Product</th><th>Unit price</th><th>Quantity</th><th>Line total</th></tr></thead>
            <tbody><?php foreach ($items as $item): ?>
                <tr><td><strong><?= escape_html($item['product_name']) ?></strong></td><td>₹<?= escape_html(number_format((float) $item['unit_price'], 2)) ?></td><td><?= (int) $item['quantity'] ?></td><td>₹<?= escape_html(number_format((float) $item['line_total'], 2)) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </section>
    <a class="btn btn-outline-secondary" href="orders.php">← All orders</a>
<?php else: ?>
    <section class="admin-table-card">
        <div class="table-heading"><div><p class="admin-overline">FULFILLMENT</p><h2>All customer orders</h2></div><span class="count-pill"><?= count($orders) ?> total</span></div>
        <div class="table-responsive"><table class="table align-middle admin-table">
            <thead><tr><th>Order ID</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody><?php foreach ($orders as $item): ?>
                <tr><td><strong><?= escape_html($item['order_code']) ?></strong></td><td><?= escape_html($item['customer_name']) ?><small><?= escape_html($item['customer_phone']) ?></small></td><td><?= (int) $item['unit_count'] ?></td><td>₹<?= escape_html(number_format((float) $item['total_amount'], 2)) ?></td><td><?= escape_html($item['payment_method']) ?><small><?= escape_html($item['payment_status']) ?></small></td><td><?= escape_html($item['order_status']) ?></td><td><?= escape_html(date('M j, Y', strtotime($item['created_at']))) ?></td><td><a class="btn btn-sm btn-outline-secondary" href="orders.php?id=<?= (int) $item['id'] ?>">View</a></td></tr>
            <?php endforeach; ?>
            <?php if ($orders === []): ?><tr><td colspan="8" class="empty-table">No customer orders have been placed yet.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/partials/admin-footer.php'; ?>
