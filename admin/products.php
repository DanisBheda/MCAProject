<?php
require_once dirname(__DIR__) . '/partials/admin-auth.php';
admin_require_login();

$errors = [];
$products = [];
$productPrices = [];
$pdo = null;
$productId = isset($_GET['edit']) && is_string($_GET['edit']) ? $_GET['edit'] : '';
$editingProduct = null;
$defaults = [
    'name' => '',
    'category' => '',
    'type' => '',
    'origin' => '',
    'badge' => '',
    'description' => '',
    'price' => '',
    'price_unit' => 'kg',
    'image' => '',
    'moisture' => '',
    'grade' => '',
    'packaging' => '',
    'certification' => '',
    'highlights' => '',
];
$values = $defaults;

try {
    $pdo = database_connection();
    $productPrices = $pdo->query('SELECT product_id, price FROM product_prices')->fetchAll(PDO::FETCH_KEY_PAIR);
    $products = admin_read_products();
    foreach ($products as $product) {
        if ($productId !== '' && (string) ($product['id'] ?? '') === $productId) {
            $editingProduct = $product;
            $details = is_array($product['details'] ?? null) ? $product['details'] : [];
            $values = [
                'name' => (string) ($product['name'] ?? ''),
                'category' => (string) ($product['category'] ?? ''),
                'type' => (string) ($product['type'] ?? ''),
                'origin' => (string) ($product['origin'] ?? ''),
                'badge' => (string) ($product['badge'] ?? ''),
                'description' => (string) ($product['description'] ?? ''),
                'price' => (string) ($productPrices[(string) $product['id']] ?? ''),
                'price_unit' => (string) ($product['price_unit'] ?? 'kg'),
                'image' => (string) ($product['image'] ?? ''),
                'moisture' => (string) ($details['Moisture'] ?? ''),
                'grade' => (string) ($details['Grade'] ?? ''),
                'packaging' => (string) ($details['Packaging'] ?? ''),
                'certification' => (string) ($details['Certification'] ?? ''),
                'highlights' => implode("\n", is_array($product['highlights'] ?? null) ? $product['highlights'] : []),
            ];
            break;
        }
    }
    if ($productId !== '' && $editingProduct === null) {
        $errors[] = 'That product could not be found.';
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_valid_csrf_token($_POST['csrf_token'] ?? null)) {
            $errors[] = 'Your form session expired. Please reload and try again.';
        } else {
            $action = form_value('action');
            $postedId = form_value('id');
            if ($action === 'delete') {
                $updatedProducts = [];
                $removedImage = '';
                $deleted = false;
                foreach ($products as $product) {
                    if ((string) ($product['id'] ?? '') === $postedId) {
                        $removedImage = (string) ($product['image'] ?? '');
                        $deleted = true;
                    } else {
                        $updatedProducts[] = $product;
                    }
                }
                if ($deleted) {
                    admin_write_products($updatedProducts);
                    $deletePrice = $pdo->prepare('DELETE FROM product_prices WHERE product_id = :product_id');
                    $deletePrice->execute(['product_id' => $postedId]);
                    admin_remove_unused_product_image($removedImage, $updatedProducts);
                }
                admin_set_flash('success', $deleted ? 'The product was deleted.' : 'That product no longer exists.');
                admin_redirect('products.php');
            }

            if ($action === 'save') {
                foreach (array_keys($defaults) as $field) {
                    $values[$field] = form_value($field);
                }
                $postedId = form_value('existing_id');
                $editingProduct = null;
                foreach ($products as $product) {
                    if ($postedId !== '' && (string) ($product['id'] ?? '') === $postedId) {
                        $editingProduct = $product;
                        break;
                    }
                }

                foreach (['name' => 160, 'category' => 100, 'type' => 100, 'origin' => 160, 'badge' => 100, 'description' => 2000] as $field => $limit) {
                    if ($values[$field] === '') {
                        $errors[] = ucfirst($field) . ' is required.';
                    } elseif (mb_strlen($values[$field], 'UTF-8') > $limit) {
                        $errors[] = ucfirst($field) . ' must be no longer than ' . $limit . ' characters.';
                    }
                }
                if ($values['price'] === '') {
                    $errors[] = 'Enter a product price.';
                }
                if ($values['price'] !== '' && !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $values['price'])) {
                    $errors[] = 'Enter a valid non-negative product price.';
                }
                if (!in_array($values['price_unit'], ['kg', 'litre', 'piece'], true)) {
                    $errors[] = 'Choose a valid product pricing unit.';
                }
                if (strlen($values['image']) > 1000) {
                    $errors[] = 'The image URL must be no longer than 1000 characters.';
                }
                if (mb_strlen($values['highlights'], 'UTF-8') > 5000) {
                    $errors[] = 'Product highlights must be no longer than 5000 characters.';
                }

                if ($errors === []) {
                    $image = $values['image'];
                    if ($editingProduct !== null && $image === '') {
                        $image = (string) ($editingProduct['image'] ?? '');
                    }
                    $image = admin_save_uploaded_image($image);
                    if ($image === '' || !admin_valid_product_image_url($image)) {
                        $errors[] = 'Provide a valid HTTP(S) image URL or upload a product image.';
                    } else {
                        $highlights = array_values(array_filter(
                            array_map('trim', preg_split('/\r\n|\n|\r/', $values['highlights']) ?: []),
                            static function ($highlight): bool {
                                return $highlight !== '';
                            }
                        ));
                        $details = is_array($editingProduct['details'] ?? null) ? $editingProduct['details'] : [];
                        foreach (['Moisture' => 'moisture', 'Grade' => 'grade', 'Packaging' => 'packaging', 'Certification' => 'certification'] as $detail => $field) {
                            if ($values[$field] !== '') {
                                $details[$detail] = $values[$field];
                            } else {
                                unset($details[$detail]);
                            }
                        }
                        $savedProduct = array_merge($editingProduct ?? [], [
                            'id' => $editingProduct !== null ? $editingProduct['id'] : 'product-' . bin2hex(random_bytes(8)),
                            'name' => $values['name'],
                            'category' => $values['category'],
                            'type' => $values['type'],
                            'origin' => $values['origin'],
                            'badge' => $values['badge'],
                            'description' => $values['description'],
                            'price_unit' => $values['price_unit'],
                            'image' => $image,
                            'details' => $details,
                            'highlights' => $highlights,
                        ]);
                        unset($savedProduct['price']);
                        $updatedProducts = [];
                        $saved = false;
                        foreach ($products as $product) {
                            if ($editingProduct !== null && (string) ($product['id'] ?? '') === (string) $editingProduct['id']) {
                                $updatedProducts[] = $savedProduct;
                                $saved = true;
                            } else {
                                $updatedProducts[] = $product;
                            }
                        }
                        if (!$saved) {
                            $updatedProducts[] = $savedProduct;
                        }
                        if ($values['price'] === '') {
                            $removePrice = $pdo->prepare('DELETE FROM product_prices WHERE product_id = :product_id');
                            $removePrice->execute(['product_id' => $savedProduct['id']]);
                        } else {
                            $savePrice = $pdo->prepare(
                                'INSERT INTO product_prices (product_id, price) VALUES (:product_id, :price)
                                 ON DUPLICATE KEY UPDATE price = VALUES(price)'
                            );
                            $savePrice->execute([
                                'product_id' => $savedProduct['id'],
                                'price' => number_format((float) $values['price'], 2, '.', ''),
                            ]);
                        }
                        admin_write_products($updatedProducts);
                        if ($editingProduct !== null && ($editingProduct['image'] ?? '') !== $image) {
                            admin_remove_unused_product_image((string) $editingProduct['image'], $updatedProducts);
                        }
                        admin_set_flash('success', $saved ? 'Product details were updated.' : 'The product was added to the website catalog.');
                        admin_redirect('products.php');
                    }
                }
            }
        }
    }
} catch (PDOException $exception) {
    error_log('Aurelia admin product database error: ' . $exception->getMessage());
    $errors[] = 'The database connection could not be opened.';
} catch (RuntimeException $exception) {
    error_log('Aurelia admin product error: ' . $exception->getMessage());
    $errors[] = $exception->getMessage();
}

$showProductModal = $editingProduct !== null
    || ($_SERVER['REQUEST_METHOD'] === 'POST' && form_value('action') === 'save');
$adminPageTitle = 'Manage products';
$adminActivePage = 'products';
require dirname(__DIR__) . '/partials/admin-header.php';
?>
<?php if ($errors !== [] && !$showProductModal): ?>
    <div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= escape_html($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="d-flex justify-content-end mb-3">
    <?php if ($editingProduct !== null): ?>
        <a class="btn btn-admin" href="products.php">Add Product</a>
    <?php else: ?>
        <button class="btn btn-admin" type="button" data-bs-toggle="modal" data-bs-target="#productModal">Add Product</button>
    <?php endif; ?>
</div>

<div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <p class="admin-overline mb-1"><?= $editingProduct !== null ? 'EDIT CATALOG ITEM' : 'NEW CATALOG ITEM' ?></p>
                    <h2 class="modal-title fs-5" id="productModalTitle"><?= $editingProduct !== null ? 'Edit product' : 'Add a product' ?></h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if ($errors !== []): ?>
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= escape_html($error) ?></li><?php endforeach; ?></ul>
                    </div>
                <?php endif; ?>
                <p>Changes are saved to the same catalog used on the public shop pages.</p>
    <form method="post" action="products.php<?= $editingProduct !== null ? '?edit=' . urlencode((string) $editingProduct['id']) : '' ?>" enctype="multipart/form-data" class="row g-3">
        <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="existing_id" value="<?= escape_html((string) ($editingProduct['id'] ?? '')) ?>">
        <?php
        $productFields = [
            'name' => ['Product name', 160],
            'category' => ['Category', 100],
            'type' => ['Type', 100],
            'origin' => ['Origin', 160],
            'badge' => ['Badge', 100],
            'price' => ['Indicative price (INR)', 30],
        ];
        foreach ($productFields as $field => [$label, $limit]):
        ?>
            <div class="col-md-6">
                <label class="form-label" for="product-<?= escape_html($field) ?>"><?= escape_html($label) ?></label>
                <input class="form-control" id="product-<?= escape_html($field) ?>" name="<?= escape_html($field) ?>"<?= $field === 'price' ? ' type="number" min="0" step="0.01" required' : ' type="text" maxlength="' . $limit . '"' ?> value="<?= escape_html($values[$field]) ?>"<?= $field !== 'price' ? ' required' : '' ?>>
            </div>
        <?php endforeach; ?>
        <div class="col-md-6">
            <label class="form-label" for="product-price-unit">Price per</label>
            <select class="form-select" id="product-price-unit" name="price_unit" required>
                <?php foreach (['kg' => 'Kilogram (kg)', 'litre' => 'Litre (L)', 'piece' => 'Piece'] as $unit => $label): ?>
                    <option value="<?= escape_html($unit) ?>"<?= $values['price_unit'] === $unit ? ' selected' : '' ?>><?= escape_html($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="product-description">Description</label>
            <textarea class="form-control" id="product-description" name="description" rows="3" maxlength="2000" required><?= escape_html($values['description']) ?></textarea>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="product-image">Image URL</label>
            <input class="form-control" id="product-image" name="image" type="text" maxlength="1000" value="<?= escape_html($values['image']) ?>" placeholder="https://example.com/product.jpg">
            <div class="form-text">Or upload a JPG, PNG, WEBP, or GIF image (max 5 MB).</div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="product-upload">Upload image</label>
            <input class="form-control" id="product-upload" name="image_upload" type="file" accept="image/jpeg,image/png,image/webp,image/gif">
            <?php if ($values['image'] !== ''): ?><img class="current-product-image" src="<?= escape_html($values['image']) ?>" alt="Current product"><?php endif; ?>
        </div>
        <?php
        foreach (['moisture' => 'Moisture / form', 'grade' => 'Grade', 'packaging' => 'Packaging', 'certification' => 'Certification'] as $field => $label):
        ?>
            <div class="col-md-6">
                <label class="form-label" for="product-<?= escape_html($field) ?>"><?= escape_html($label) ?></label>
                <input class="form-control" id="product-<?= escape_html($field) ?>" name="<?= escape_html($field) ?>" maxlength="255" value="<?= escape_html($values[$field]) ?>">
            </div>
        <?php endforeach; ?>
        <div class="col-12">
            <label class="form-label" for="product-highlights">Highlights (one per line)</label>
            <textarea class="form-control" id="product-highlights" name="highlights" rows="3"><?= escape_html($values['highlights']) ?></textarea>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-admin" type="submit"><?= $editingProduct !== null ? 'Save changes' : 'Add product' ?></button>
            <?php if ($editingProduct !== null): ?><a class="btn btn-outline-secondary" href="products.php">Cancel</a><?php endif; ?>
        </div>
    </form>
            </div>
        </div>
    </div>
</div>
<?php if ($showProductModal): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('productModal')).show();
});
</script>
<?php endif; ?>

<section class="admin-table-card">
    <div class="table-heading"><div><p class="admin-overline">LIVE WEBSITE CATALOG</p><h2>All products</h2></div><span class="count-pill"><?= count($products) ?> total</span></div>
    <div class="table-responsive">
        <table class="table align-middle admin-table">
            <thead><tr><th>Image</th><th>Product</th><th>Category</th><th>Price</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><img class="product-thumb" src="<?= escape_html((string) ($product['image'] ?? '')) ?>" alt=""></td>
                    <td><strong><?= escape_html((string) ($product['name'] ?? '')) ?></strong><small><?= escape_html((string) ($product['type'] ?? '')) ?></small></td>
                    <td><?= escape_html((string) ($product['category'] ?? '')) ?></td>
                    <td><?= isset($productPrices[(string) $product['id']]) ? '₹' . escape_html((string) $productPrices[(string) $product['id']]) . ' / ' . escape_html((string) ($product['price_unit'] ?? 'unit')) : 'Price not set' ?></td>
                    <td><div class="table-actions">
                        <a class="btn btn-sm btn-outline-secondary" href="products.php?edit=<?= urlencode((string) $product['id']) ?>">Edit</a>
                        <form method="post" action="products.php" onsubmit="return confirm('Delete this product from the live website catalog?');">
                            <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= escape_html((string) $product['id']) ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                        </form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($products === []): ?><tr><td colspan="5" class="empty-table">No products in the catalog.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require dirname(__DIR__) . '/partials/admin-footer.php'; ?>
