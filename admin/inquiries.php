<?php
require_once dirname(__DIR__) . '/partials/admin-auth.php';
require_once dirname(__DIR__) . '/partials/inquiry-mail.php';
admin_require_login();

$errors = [];
$inquiries = [];
$inquiry = null;
$quotePrice = '';
$minimumOrderQuantity = '';
$inquiryId = isset($_GET['id']) && is_string($_GET['id']) && ctype_digit($_GET['id'])
    ? (int) $_GET['id']
    : 0;

try {
    $pdo = database_connection();
    ensure_inquiry_quote_columns($pdo);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $quotePrice = form_value('quote_price');
        $minimumOrderQuantity = form_value('minimum_order_quantity');

        if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Your form session expired. Please reload and try again.';
        } else {
            $postedId = form_value('inquiry_id');
            if (!ctype_digit($postedId) || (int) $postedId < 1) {
                $errors[] = 'Choose a valid inquiry.';
            } elseif (
                $quotePrice === '' ||
                mb_strlen($quotePrice, 'UTF-8') > 160 ||
                $minimumOrderQuantity === '' ||
                mb_strlen($minimumOrderQuantity, 'UTF-8') > 160
            ) {
                $errors[] = 'Enter a price and minimum order quantity, each no longer than 160 characters.';
            } else {
                $pdo->beginTransaction();
                $findForQuote = $pdo->prepare(
                    'SELECT customer_name, email, product_name, inquiry_status
                     FROM inquiries WHERE id = :id FOR UPDATE'
                );
                $findForQuote->execute(['id' => (int) $postedId]);
                $quoteInquiry = $findForQuote->fetch();

                if (!$quoteInquiry) {
                    $pdo->rollBack();
                    $errors[] = 'The selected inquiry could not be found.';
                } elseif ($quoteInquiry['inquiry_status'] !== 'New') {
                    $pdo->rollBack();
                    $errors[] = 'This inquiry has already been reviewed.';
                } else {
                    try {
                        send_inquiry_quote_email(
                            $quoteInquiry,
                            $quotePrice,
                            $minimumOrderQuantity,
                            (int) $postedId
                        );
                    } catch (RuntimeException $exception) {
                        $pdo->rollBack();
                        error_log('Aurelia admin quote error: ' . $exception->getMessage());
                        $errors[] = $exception->getMessage();
                    }

                    if ($errors === []) {
                        $update = $pdo->prepare(
                            "UPDATE inquiries
                             SET inquiry_status = 'Reviewed',
                                 quote_price = :quote_price,
                                 minimum_order_quantity = :minimum_order_quantity,
                                 quote_sent_at = CURRENT_TIMESTAMP
                             WHERE id = :id AND inquiry_status = 'New'"
                        );
                        $update->execute([
                            'quote_price' => $quotePrice,
                            'minimum_order_quantity' => $minimumOrderQuantity,
                            'id' => (int) $postedId,
                        ]);
                        $pdo->commit();
                        admin_set_flash('success', 'Quote email sent and inquiry marked as reviewed.');
                        admin_redirect('inquiries.php?id=' . (int) $postedId);
                    }
                }
            }
        }
    }

    if ($inquiryId > 0) {
        $findInquiry = $pdo->prepare(
            'SELECT i.id, i.user_id, i.customer_name, i.company, i.email, i.product_name,
                    i.message, i.inquiry_status, i.quote_price, i.minimum_order_quantity,
                    i.quote_sent_at, i.submitted_at
             FROM inquiries i WHERE i.id = :id'
        );
        $findInquiry->execute(['id' => $inquiryId]);
        $inquiry = $findInquiry->fetch() ?: null;
    } else {
        $inquiries = $pdo->query(
            'SELECT id, user_id, customer_name, company, email, product_name,
                    message, inquiry_status, submitted_at
             FROM inquiries ORDER BY submitted_at DESC, id DESC'
        )->fetchAll();
    }
} catch (PDOException $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Aurelia admin inquiries database error: ' . $exception->getMessage());
    $errors[] = 'Product inquiries could not be loaded. Check the database setup and try again.';
}

$adminPageTitle = 'Product inquiries';
$adminActivePage = 'inquiries';
require dirname(__DIR__) . '/partials/admin-header.php';
?>
<?php if ($errors !== []): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= escape_html($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

<?php if ($inquiryId > 0 && $inquiry === null): ?>
    <section class="admin-info-card"><h2>Inquiry not found</h2><a href="inquiries.php">Back to inquiries</a></section>
<?php elseif ($inquiry !== null): ?>
    <section class="admin-info-card">
        <div class="table-heading">
            <div><p class="admin-overline">CUSTOMER ENQUIRY</p><h2><?= escape_html($inquiry['product_name']) ?></h2></div>
            <span class="count-pill"><?= escape_html($inquiry['inquiry_status']) ?></span>
        </div>
        <div class="row g-4">
            <div class="col-md-5">
                <h3 class="admin-subheading">Customer</h3>
                <p><strong><?= escape_html($inquiry['customer_name']) ?></strong><br>
                    <?= escape_html($inquiry['company'] ?? '') ?><br>
                    <a href="mailto:<?= escape_html($inquiry['email']) ?>"><?= escape_html($inquiry['email']) ?></a><br>
                    <?= $inquiry['user_id'] !== null ? 'Registered user #' . (int) $inquiry['user_id'] : 'Guest inquiry' ?></p>
                <p class="text-secondary">Received <?= escape_html(date('M j, Y · g:i a', strtotime($inquiry['submitted_at']))) ?></p>
            </div>
            <div class="col-md-7">
                <h3 class="admin-subheading">Customer requirements</h3>
                <p class="inquiry-message"><?= nl2br(escape_html($inquiry['message'])) ?></p>
            </div>
        </div>
        <?php if ($inquiry['inquiry_status'] === 'Reviewed' && !empty($inquiry['quote_sent_at'])): ?>
            <div class="alert alert-success mb-0">
                <h3 class="h5">Quote emailed to customer</h3>
                <p><strong>Price:</strong> <?= escape_html((string) $inquiry['quote_price']) ?></p>
                <p><strong>Minimum order quantity (MOQ):</strong> <?= escape_html((string) $inquiry['minimum_order_quantity']) ?></p>
                <p class="mb-0">Email accepted for delivery <?= escape_html(date('M j, Y · g:i a', strtotime($inquiry['quote_sent_at']))) ?></p>
            </div>
        <?php elseif ($inquiry['inquiry_status'] === 'Reviewed'): ?>
            <div class="alert alert-secondary mb-0">This inquiry was reviewed before quote emails were enabled.</div>
        <?php endif; ?>
        <?php if ($inquiry['inquiry_status'] === 'New'): ?>
            <form method="post" action="inquiries.php?id=<?= (int) $inquiry['id'] ?>">
                <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                <input type="hidden" name="inquiry_id" value="<?= (int) $inquiry['id'] ?>">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="quote-price">Price</label>
                        <input class="form-control" id="quote-price" name="quote_price" maxlength="160" value="<?= escape_html($quotePrice) ?>" placeholder="e.g. USD 1,200 per metric ton" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="minimum-order-quantity">Minimum order quantity (MOQ)</label>
                        <input class="form-control" id="minimum-order-quantity" name="minimum_order_quantity" maxlength="160" value="<?= escape_html($minimumOrderQuantity) ?>" placeholder="e.g. 5 metric tons" required>
                    </div>
                </div>
                <button class="btn btn-admin" type="submit">Send quote and mark reviewed</button>
            </form>
        <?php endif; ?>
    </section>
    <a class="btn btn-outline-secondary" href="inquiries.php">← All inquiries</a>
<?php else: ?>
    <section class="admin-table-card">
        <div class="table-heading">
            <div><p class="admin-overline">BUYER FOLLOW-UP</p><h2>Product inquiries</h2></div>
            <span class="count-pill"><?= count($inquiries) ?> total</span>
        </div>
        <div class="table-responsive"><table class="table align-middle admin-table">
            <thead><tr><th>Customer</th><th>Product</th><th>Email</th><th>Inquiry</th><th>Status</th><th>Received</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($inquiries as $item): ?>
                <tr>
                    <td><strong><?= escape_html($item['customer_name']) ?></strong><small><?= escape_html($item['company'] ?? '') ?><?= $item['user_id'] !== null ? ' · Registered user' : ' · Guest' ?></small></td>
                    <td><?= escape_html($item['product_name']) ?></td>
                    <td><?= escape_html($item['email']) ?></td>
                    <td><?= escape_html(mb_strimwidth($item['message'], 0, 75, '…', 'UTF-8')) ?></td>
                    <td><?= escape_html($item['inquiry_status']) ?></td>
                    <td><?= escape_html(date('M j, Y', strtotime($item['submitted_at']))) ?></td>
                    <td><a class="btn btn-sm btn-outline-secondary" href="inquiries.php?id=<?= (int) $item['id'] ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($inquiries === []): ?><tr><td colspan="7" class="empty-table">No product inquiries have been submitted yet.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/partials/admin-footer.php'; ?>
