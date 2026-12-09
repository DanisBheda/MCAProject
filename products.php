<?php
$activePage = 'products';
$pageTitle = 'Products | Aurelia Exports';
require_once __DIR__ . '/partials/auth.php';
require_once __DIR__ . '/partials/shop.php';
$products = shop_products();
$categories = array_values(array_unique(array_column($products, 'category')));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore Aurelia Exports' rice, cotton, and agricultural input catalog.">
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
            <section class="page-intro">
                <p class="eyebrow">Aurelia product catalog</p>
                <h1>Products for considered sourcing.</h1>
                <p>Explore our current range of export-ready agricultural commodities and textile inputs. Product specifications are available on each listing.</p>
                <p class="product-price-note">Indicative prices only; final export pricing depends on grade, order volume, and delivery terms.</p>
            </section>

            <section class="catalog-section" aria-label="Product catalog">
                <div class="catalog-toolbar">
                    <label class="catalog-search">
                        <span>Search catalog</span>
                        <input id="productSearch" type="search" placeholder="Try rice, cotton, or fertilizer" aria-label="Search products">
                    </label>
                    <label class="catalog-category">
                        <span>Category</span>
                        <select id="categoryFilter" aria-label="Filter by category">
                            <option value="">All categories</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= escape_html(strtolower($category)) ?>"><?= escape_html($category) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <p class="catalog-count"><?= count($products) ?> products</p>
                </div>

                <div class="product-grid" id="productGrid">
                    <?php foreach ($products as $product): ?>
                        <article class="product-card" data-name="<?= escape_html(strtolower($product['name'])) ?>" data-category="<?= escape_html(strtolower($product['category'])) ?>" data-type="<?= escape_html(strtolower($product['type'])) ?>">
                            <div class="product-image-wrap">
                                <img src="<?= escape_html($product['image']) ?>" alt="<?= escape_html($product['name']) ?>" loading="lazy">
                            </div>
                            <div class="product-meta">
                                <div class="meta-row">
                                    <span class="product-badge"><?= escape_html($product['badge']) ?></span>
                                    <span class="product-category"><?= escape_html($product['category']) ?></span>
                                </div>
                                <h3><?= escape_html($product['name']) ?></h3>
                                <p><?= escape_html($product['description']) ?></p>
                                <?php if (!empty($product['price'])): ?>
                                    <p class="product-price"><?= shop_format_amount((float) $product['price']) ?> / <?= escape_html((string) ($product['price_unit'] ?? 'unit')) ?></p>
                                <?php else: ?>
                                    <p class="product-price-note">Price on request</p>
                                <?php endif; ?>
                                <div class="card-footer">
                                    <span><?= escape_html($product['origin']) ?></span>
                                    <a class="details-link" href="product.php?id=<?= urlencode($product['id']) ?>">Specifications <span aria-hidden="true">→</span></a>
                                </div>
                                <a class="product-request-link" href="contact.php?product_id=<?= urlencode((string) $product['id']) ?>&amp;interest=<?= urlencode((string) $product['category']) ?>#inquiry">Enquire about this product <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <p class="empty-results" id="emptyResults" hidden>No products match those filters. Try another search or category.</p>
            </section>
        </main>
        <?php require __DIR__ . '/partials/site-footer.php'; ?>
    </div>
</body>
</html>