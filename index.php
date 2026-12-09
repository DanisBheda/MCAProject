<?php
$pageTitle = 'Aurelia Exports | Premium rice, cotton & organic inputs';
$activePage = 'home';
require_once __DIR__ . '/partials/auth.php';
require_once __DIR__ . '/partials/shop.php';
$products = shop_products();
$categories = [
    ['name' => 'Rice', 'info' => 'Premium aromatic and non-basmati grades', 'icon' => '🌾'],
    ['name' => 'Cotton', 'info' => 'Long staple fiber and sustainable yarn', 'icon' => '🧵'],
    ['name' => 'Organic Fertilizers', 'info' => 'Agri inputs for healthier harvests', 'icon' => '🌱'],
];
$benefits = [
    ['title' => 'Export-ready sourcing', 'text' => 'We work with verified producers, strong inspection records, and reliable shipment planning for global buyers.'],
    ['title' => 'Transparent quality standards', 'text' => 'Every category is backed by documentation, inspection support, and product traceability.'],
    ['title' => 'Tailored buyer support', 'text' => 'We help upstream and downstream buyers with catalogs, travel support, and procurement guidance.'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Premium export sourcing for rice, cotton, and organic fertilizers. Request our brochure and catalog.">
    <title><?= escape_html($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v=10">
</head>
<body>
    <div class="page-shell luxury-shell">
        <?php require __DIR__ . '/partials/site-header.php'; ?>

        <main>
            <section class="hero" id="home">
                <div class="hero-copy">
                    <p class="eyebrow">Premium global sourcing • export quality • buyer-first service</p>
                    <h1>Export-grade commodities shaped for premium markets.</h1>
                    <p class="lead">From aromatic rice and staple cotton to organic fertilizers and agri-inputs, we deliver trusted supply, consistent quality, and a polished buyer experience for international trade partners.</p>

                    <div class="search-box" aria-label="Search our products">
                        <input id="productSearch" type="search" placeholder="Search rice, cotton, fertilizers..." aria-label="Search products">
                        <button type="button" id="searchButton">Search</button>
                    </div>

                    <div class="hero-metrics">
                        <div>
                            <strong><?= count($categories) ?></strong>
                            <span>core categories</span>
                        </div>
                        <div>
                            <strong><?= count($products) ?></strong>
                            <span>catalog products</span>
                        </div>
                        <div>
                            <strong>1:1</strong>
                            <span>buyer support</span>
                        </div>
                    </div>
                </div>

                <div class="hero-visual" aria-label="Premium export supply display">
                    <div class="hero-image-overlay"></div>
                    <div class="ship-panel">
                        <span class="chip">Global supply</span>
                        <h2>Export sourcing, made dependable.</h2>
                        <p>Rice, cotton and organic inputs, supported by clear specifications, quality checks and shipment coordination.</p>
                        <div class="mini-grid">
                            <div>
                                <strong>3 categories</strong>
                                <span>Rice · cotton · agri inputs</span>
                            </div>
                            <div>
                                <strong>Buyer focused</strong>
                                <span>Support from brief to shipment</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="feature-strip" id="categories" aria-label="Categories">
                <?php foreach ($categories as $category): ?>
                    <div class="feature-pill">
                        <span class="feature-icon"><?= escape_html($category['icon']) ?></span>
                        <strong><?= escape_html($category['name']) ?></strong>
                        <small><?= escape_html($category['info']) ?></small>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="products" id="products">
                <div class="section-heading">
                    <div>
                        <p class="eyebrow dark">Featured export products</p>
                        <h2>Curated solutions for global buyers</h2>
                        <p class="product-price-note">Indicative INR prices per unit; final export pricing depends on grade, order volume, and delivery terms.</p>
                    </div>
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
                                    <a class="details-link" href="product.php?id=<?= urlencode($product['id']) ?>">View details <span aria-hidden="true">→</span></a>
                                </div>
                                <a class="product-request-link" href="contact.php?product_id=<?= urlencode((string) $product['id']) ?>&amp;interest=<?= urlencode((string) $product['category']) ?>#inquiry">Enquire about this product <span aria-hidden="true">↗</span></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="steps" id="how-it-works">
                <div class="section-heading narrow">
                    <div>
                        <p class="eyebrow dark">How global buyers work with us</p>
                        <h2>From discovery to shipment</h2>
                    </div>
                </div>

                <div class="step-grid">
                    <div class="step-card">
                        <span>01</span>
                        <h3>Discover product fit</h3>
                        <p>Buyers search our site, compare categories, and learn about our export-grade product lines.</p>
                    </div>
                    <div class="step-card">
                        <span>02</span>
                        <h3>Review the catalog</h3>
                        <p>We provide a refined export catalog with product origin, compliance details, and supply readiness.</p>
                    </div>
                    <div class="step-card">
                        <span>03</span>
                        <h3>Request brochure</h3>
                        <p>Clients ask for a brochure or catalog to move into sampling, procurement, and logistics planning.</p>
                    </div>
                </div>
            </section>

            <section class="benefits">
                <div class="section-heading narrow">
                    <div>
                        <p class="eyebrow dark">Why leading buyers choose us</p>
                        <h2>Built for performance and trust</h2>
                    </div>
                </div>

                <div class="benefit-grid">
                    <?php foreach ($benefits as $benefit): ?>
                        <article class="benefit-card">
                            <div class="benefit-icon" aria-hidden="true">✦</div>
                            <h3><?= escape_html($benefit['title']) ?></h3>
                            <p><?= escape_html($benefit['text']) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="brochure" id="catalog">
                <div class="brochure-copy">
                    <p class="eyebrow dark">Request our catalog</p>
                    <h2>Receive the full export brochure for our current range.</h2>
                    <p>Ask for our catalog to receive product information, category updates, and a direct conversation with our export team.</p>
                    <ul>
                        <li>Complete current product catalog</li>
                        <li>Export specifications and compliance details</li>
                        <li>Direct support from our sourcing specialists</li>
                    </ul>
                </div>

                <form class="brochure-form" id="brochureForm">
                    <label>
                        Full name
                        <input type="text" name="name" placeholder="Your full name" required>
                    </label>
                    <label>
                        Company name
                        <input type="text" name="company" placeholder="Your company" required>
                    </label>
                    <label>
                        Phone number
                        <input type="tel" name="phone" placeholder="Your phone number" required>
                    </label>
                    <label>
                        Email address
                        <input type="email" name="email" placeholder="Your email" required>
                    </label>
                    <label class="full-span">
                        Interested in
                        <select name="interest" required>
                            <option value="">Select category</option>
                            <option>Rice</option>
                            <option>Cotton</option>
                            <option>Organic Fertilizers</option>
                            <option>General catalog</option>
                        </select>
                    </label>
                    <button type="submit">Request catalog</button>
                </form>
            </section>
        </main>

        <?php require __DIR__ . '/partials/site-footer.php'; ?>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>
</body>
</html>
