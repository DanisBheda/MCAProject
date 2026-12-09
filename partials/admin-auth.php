<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/database.php';

function admin_is_authenticated(): bool
{
    return !empty($_SESSION['admin_authenticated']);
}

function admin_require_login(): void
{
    if (!admin_is_authenticated()) {
        header('Location: login.php');
        exit;
    }
}

function admin_products_path(): string
{
    return dirname(__DIR__) . '/data/products.json';
}

function admin_read_products(): array
{
    $contents = file_get_contents(admin_products_path());
    if ($contents === false) {
        throw new RuntimeException('The product catalog could not be read.');
    }

    $products = json_decode($contents, true);
    if (!is_array($products) || json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException('The product catalog contains invalid JSON.');
    }

    return $products;
}

function admin_write_products(array $products): void
{
    $path = admin_products_path();
    $temporaryPath = $path . '.' . bin2hex(random_bytes(8)) . '.tmp';
    $json = json_encode(array_values($products), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    if ($json === false || file_put_contents($temporaryPath, $json, LOCK_EX) === false) {
        if (is_file($temporaryPath)) {
            unlink($temporaryPath);
        }
        throw new RuntimeException('The product catalog could not be saved.');
    }

    if (!rename($temporaryPath, $path)) {
        unlink($temporaryPath);
        throw new RuntimeException('The product catalog could not be saved.');
    }
}

function admin_product_image_path(string $image): ?string
{
    if (!preg_match('~^uploads/products/([a-f0-9]{32})\.(jpg|png|webp|gif)$~', $image)) {
        return null;
    }

    return dirname(__DIR__) . '/' . $image;
}

function admin_remove_unused_product_image(string $image, array $products): void
{
    $path = admin_product_image_path($image);
    if ($path === null) {
        return;
    }

    foreach ($products as $product) {
        if (($product['image'] ?? '') === $image) {
            return;
        }
    }

    $pdo = database_connection();
    $historicalImage = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_image = :image');
    $historicalImage->execute(['image' => $image]);
    if ((int) $historicalImage->fetchColumn() > 0) {
        return;
    }

    if (is_file($path) && !unlink($path)) {
        error_log('Aurelia admin: could not remove unused product image ' . $image);
    }
}

function admin_redirect(string $location): void
{
    header('Location: ' . $location);
    exit;
}

function admin_set_flash(string $type, string $message): void
{
    $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
}

function admin_take_flash(): ?array
{
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);

    return is_array($flash) ? $flash : null;
}

function admin_valid_product_image_url(string $image): bool
{
    if (admin_product_image_path($image) !== null) {
        return true;
    }

    $scheme = parse_url($image, PHP_URL_SCHEME);
    return filter_var($image, FILTER_VALIDATE_URL)
        && in_array(strtolower((string) $scheme), ['http', 'https'], true);
}

function admin_save_uploaded_image(string $currentImage): string
{
    if (!isset($_FILES['image_upload']) || !is_array($_FILES['image_upload'])) {
        return $currentImage;
    }

    $upload = $_FILES['image_upload'];
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $currentImage;
    }
    if (($upload['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image upload failed. Please try again.');
    }
    if (!isset($upload['tmp_name'], $upload['size']) || (int) $upload['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Product images must be no larger than 5 MB.');
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($upload['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    if (!isset($extensions[$mimeType]) || @getimagesize($upload['tmp_name']) === false) {
        throw new RuntimeException('Upload a valid JPG, PNG, WEBP, or GIF image.');
    }
    if (!is_uploaded_file($upload['tmp_name'])) {
        throw new RuntimeException('The uploaded image could not be verified.');
    }

    $relativeDirectory = 'uploads/products';
    $directory = dirname(__DIR__) . '/' . $relativeDirectory;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The product image directory could not be created.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    if (!move_uploaded_file($upload['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('The product image could not be saved.');
    }

    return $relativeDirectory . '/' . $filename;
}
