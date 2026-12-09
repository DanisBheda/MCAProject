
<?php
require_once __DIR__ . '/partials/auth.php';
require_once __DIR__ . '/partials/database.php';

$activePage = 'contact';
$pageTitle = 'Contact us | Aurelia Exports';
$products = json_decode((string) file_get_contents(__DIR__ . '/data/products.json'), true) ?: [];
$productMap = [];

foreach ($products as $product) {
    if (isset($product['id'], $product['name'])) {
        $productMap[(string) $product['id']] = $product;
    }
}

$notice = '';
$error = '';
$values = [
    'name' => '',
    'company' => '',
    'email' => '',
    'product_id' => is_string($_GET['product_id'] ?? null) ? $_GET['product_id'] : '',
    'message' => ''
];

try {
    $pdo = database_connection();
    $signedInUser = authenticated_user();

    if ($signedInUser !== null) {
        $query = $pdo->prepare('SELECT name, company, email FROM users WHERE id = :id');
        $query->execute(['id' => (int) $signedInUser['id']]);
        $profile = $query->fetch();

        if ($profile) {
            $values['name'] = (string) $profile['name'];
            $values['company'] = (string) $profile['company'];
            $values['email'] = (string) $profile['email'];
        }
    }

    if (is_string($_GET['interest'] ?? null) && $values['product_id'] === '') {
        foreach ($productMap as $productId => $product) {
            if (($product['category'] ?? '') === $_GET['interest']) {
                $values['product_id'] = $productId;
                break;
            }
        }
    }

    if (!isset($productMap[$values['product_id']])) {
        $values['product_id'] = '';
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $values['product_id'] !== '') {
        $values['message'] = 'I am interested in ' . (string) $productMap[$values['product_id']]['name']
            . '. Please share your pricing, minimum order quantity (MOQ), specifications, and delivery options.';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        foreach (['name', 'company', 'email', 'product_id', 'message'] as $field) {
            $values[$field] = form_value($field);
        }

        if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
            $error = 'Your form session expired. Please reload and try again.';
        } elseif (
            $values['name'] === '' ||
            mb_strlen($values['name'], 'UTF-8') > 120 ||
            !filter_var($values['email'], FILTER_VALIDATE_EMAIL) ||
            mb_strlen($values['email'], 'UTF-8') > 254 ||
            mb_strlen($values['company'], 'UTF-8') > 160 ||
            $values['message'] === '' ||
            mb_strlen($values['message'], 'UTF-8') > 5000
        ) {
            $error = 'Please enter a valid name, email, company, and message.';
        } elseif ($values['product_id'] !== '' && !isset($productMap[$values['product_id']])) {
            $error = 'Please choose a valid product.';
        } else {
            $product = $productMap[$values['product_id']] ?? null;

            $query = $pdo->prepare(
                'INSERT INTO inquiries
                (user_id, customer_name, company, email, product_id, product_name, message)
                VALUES
                (:user_id, :customer_name, :company, :email, :product_id, :product_name, :message)'
            );

            $query->execute([
                'user_id' => $signedInUser !== null ? (int) $signedInUser['id'] : null,
                'customer_name' => $values['name'],
                'company' => $values['company'] !== '' ? $values['company'] : null,
                'email' => strtolower($values['email']),
                'product_id' => $product !== null ? $values['product_id'] : null,
                'product_name' => $product !== null ? (string) $product['name'] : 'General inquiry',
                'message' => $values['message']
            ]);

            $notice = 'Thank you, ' . $values['name'] . '. Your inquiry has been sent to our team.';
            $values['message'] = '';
        }
    }
} catch (PDOException $exception) {
    error_log('Aurelia inquiry database error: ' . $exception->getMessage());
    $error = 'Your inquiry could not be saved. Please try again later.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Contact Aurelia Exports about product specifications, sourcing, or a catalog request.">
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

    <main>
        <section class="page-intro contact-intro">
            <p class="eyebrow">Contact Aurelia Exports</p>
            <h1>Tell us what you’re looking to source.</h1>
            <p>Share your product requirements, destination, and timeline. We’ll use your notes to prepare a useful response.</p>
        </section>

        <section class="contact-layout" id="inquiry">
            <div class="contact-context">
                <p class="eyebrow dark">Buyer inquiries</p>
                <h2>A good conversation starts with the details.</h2>
                <p>To help us understand your request, include the product or category, preferred grade, approximate volume, and destination market.</p>
                <div class="contact-note"><span>01</span><p>Product and specification questions</p></div>
                <div class="contact-note"><span>02</span><p>Bulk sourcing and shipment planning</p></div>
                <div class="contact-note"><span>03</span><p>Catalog and documentation requests</p></div>
            </div>

            <form class="contact-form" method="post" action="contact.php#inquiry">
                <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">

                <?php if ($notice !== ''): ?>
                    <p class="form-message success" role="status"><?= escape_html($notice) ?></p>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <p class="form-message error" role="alert"><?= escape_html($error) ?></p>
                <?php endif; ?>

                <div class="contact-form-fields">
                    <label>Full name<input type="text" name="name" autocomplete="name" maxlength="120" value="<?= escape_html($values['name']) ?>" required></label>
                    <label>Company<input type="text" name="company" autocomplete="organization" maxlength="160" value="<?= escape_html($values['company']) ?>"></label>
                    <label>Email address<input type="email" name="email" autocomplete="email" maxlength="254" value="<?= escape_html($values['email']) ?>" required></label>

                    <label>Product interest
                        <select name="product_id">
                            <option value="">General inquiry</option>
                            <?php foreach ($productMap as $productId => $product): ?>
                                <option value="<?= escape_html($productId) ?>"<?= $values['product_id'] === $productId ? ' selected' : '' ?>>
                                    <?= escape_html((string) $product['name']) ?> — <?= escape_html((string) ($product['category'] ?? '')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>

                    <label class="contact-message">Your Requirements<textarea name="message" rows="5" maxlength="5000" placeholder="Product, grade, volume, destination, and timing" required><?= escape_html($values['message']) ?></textarea></label>
                </div>

                <button type="submit">Send inquiry <span aria-hidden="true">↗</span></button>
                <p class="privacy-note">Your inquiry is saved securely. Our team will email you with pricing and minimum order quantity after review.</p>
            </form>
        </section>
    </main>

    <?php require __DIR__ . '/partials/site-footer.php'; ?>
</div>
</body>
</html>
