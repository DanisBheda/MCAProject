<?php
require_once __DIR__ . '/partials/auth.php';
$activePage = 'about';
$pageTitle = 'About us | Aurelia Exports';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Learn about Aurelia Exports and our approach to global agricultural sourcing.">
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
            <section class="page-intro about-intro">
                <p class="eyebrow">About Aurelia Exports</p>
                <h1>Trade works better when the details are clear.</h1>
                <p>We connect international buyers with carefully sourced agricultural commodities and textile inputs, with product information and buyer communication at the center of every conversation.</p>
                <a class="button-link" href="contact.php#inquiry">Talk to our team <span aria-hidden="true">↗</span></a>
            </section>

            <section class="about-story">
                <div class="about-image" role="img" aria-label="Agricultural fields ready for harvest"></div>
                <div class="about-copy">
                    <p class="eyebrow dark">Our approach</p>
                    <h2>Thoughtful sourcing, from first brief to shipment.</h2>
                    <p>Every buyer has different specifications, timelines, and market requirements. We start by understanding those needs, then share relevant product information and coordinate the next steps with care.</p>
                    <p>Our catalog brings rice, cotton, and agricultural inputs together in one place, so buyers can compare options and ask informed questions before moving forward.</p>
                </div>
            </section>

            <section class="steps about-process">
                <div class="section-heading narrow">
                    <div>
                        <p class="eyebrow dark">How we work</p>
                        <h2>A clear path to a confident order</h2>
                    </div>
                </div>
                <div class="step-grid">
                    <article class="step-card"><span>01</span><h3>Understand the brief</h3><p>Share the product, grade, volume, destination, and timing your business needs.</p></article>
                    <article class="step-card"><span>02</span><h3>Review the fit</h3><p>Compare available product details and align on specifications before discussing an order.</p></article>
                    <article class="step-card"><span>03</span><h3>Coordinate supply</h3><p>Work through the practical details of sampling, documentation, and shipment planning.</p></article>
                </div>
            </section>

            <section class="about-cta">
                <div><p class="eyebrow">Start a conversation</p><h2>Have a sourcing requirement?</h2></div>
                <a class="button-link" href="contact.php#inquiry">Send an inquiry <span aria-hidden="true">↗</span></a>
            </section>
        </main>
        <?php require __DIR__ . '/partials/site-footer.php'; ?>
    </div>
</body>
</html>