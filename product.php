<?php
$productId = $_GET['id'] ?? '';
require_once __DIR__ . '/partials/auth.php';
require_once __DIR__ . '/partials/shop.php';
$products = shop_products();
$product = null;
foreach ($products as $item) {
    if (($item['id'] ?? '') === $productId) {
        $product = $item;
        break;
    }
}

if (!$product) {
    header('Location: index.php');
    exit;
}
$activePage = 'products';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escape_html($product['name']) ?> | Aurelia Exports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v=10">
</head>
<body>
    <div class="wrap">
        <?php require __DIR__ . '/partials/site-header.php'; ?>

        <div class="product-layout">
            <div class="gallery">
                <div class="main-image">
                    <img src="<?= escape_html($product['image']) ?>" alt="<?= escape_html($product['name']) ?>">
                </div>
                <div class="thumbs">
                    <?php foreach (($product['gallery'] ?? []) as $galleryImage): ?>
                        <img src="<?= escape_html($galleryImage) ?>" alt="<?= escape_html($product['name']) ?> detail" loading="lazy">
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="info">
                <span class="badge"><?= escape_html($product['badge']) ?></span>
                <h1><?= escape_html($product['name']) ?></h1>
                <div class="sub"><?= escape_html($product['description']) ?></div>

                <div class="meta">
                    <div>
                        <span>Category</span>
                        <strong><?= escape_html($product['category']) ?></strong>
                    </div>
                    <div>
                        <span>Type</span>
                        <strong><?= escape_html($product['type']) ?></strong>
                    </div>
                    <div>
                        <span>Origin</span>
                        <strong><?= escape_html($product['origin']) ?></strong>
                    </div>
                    <div>
                        <span>Packaging</span>
                        <strong><?= escape_html($product['details']['Packaging'] ?? 'Export ready') ?></strong>
                    </div>
                    <?php if (!empty($product['price'])): ?>
                        <div>
                            <span>Price</span>
                            <strong><?= shop_format_amount((float) $product['price']) ?> / <?= escape_html((string) ($product['price_unit'] ?? 'unit')) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>

                <ul class="highlights">
                    <?php foreach (($product['highlights'] ?? []) as $highlight): ?>
                        <li><?= escape_html($highlight) ?></li>
                    <?php endforeach; ?>
                </ul>
                <div class="purchase-box">
                    <?php if (!empty($product['price'])): ?>
                        <strong><?= shop_format_amount((float) $product['price']) ?> / <?= escape_html((string) ($product['price_unit'] ?? 'unit')) ?></strong>
                    <?php else: ?>
                        <strong>Price on request</strong>
                        <p class="price-request-note">Indicative price. Final export pricing depends on grade, order volume, and delivery terms.</p>
                    <?php endif; ?>
                    <a class="product-request-link" href="contact.php?product_id=<?= urlencode((string) $product['id']) ?>&amp;interest=<?= urlencode((string) $product['category']) ?>#inquiry">Enquire about this product <span aria-hidden="true">↗</span></a>
                </div>
            </div>
        </div>

        <section class="section">
            <h2>Product details</h2>
            <div class="details">
                <?php foreach (($product['details'] ?? []) as $key => $value): ?>
                    <div class="detail-item">
                        <span><?= escape_html($key) ?></span>
                        <strong><?= escape_html($value) ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="section">
            <h2>Reviews</h2>
            <div class="review-list">
                <?php foreach (($product['reviews'] ?? []) as $review): ?>
                    <div class="review">
                        <div class="stars"><?= str_repeat('★', (int) $review['rating']) ?></div>
                        <strong><?= escape_html($review['author']) ?></strong>
                        <p><?= escape_html($review['text']) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php require __DIR__ . '/partials/site-footer.php'; ?>
    </div>
</body>
</html>
