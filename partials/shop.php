<?php
require_once __DIR__ . '/database.php';

function shop_products(?PDO $pdo = null): array
{
    $path = dirname(__DIR__) . '/data/products.json';
    $contents = file_get_contents($path);
    if ($contents === false) {
        throw new RuntimeException('The product catalog could not be read.');
    }
    $products = json_decode($contents, true);
    if (!is_array($products) || json_last_error() !== JSON_ERROR_NONE) {
        throw new RuntimeException('The product catalog contains invalid JSON.');
    }

    $pdo = $pdo ?? database_connection();
    $prices = $pdo->query('SELECT product_id, price FROM product_prices')->fetchAll();
    $priceMap = [];
    foreach ($prices as $price) {
        $priceMap[(string) $price['product_id']] = (string) $price['price'];
    }
    foreach ($products as &$product) {
        $productId = (string) ($product['id'] ?? '');
        if (isset($priceMap[$productId])) {
            $product['price'] = $priceMap[$productId];
        } else {
            unset($product['price']);
        }
    }
    unset($product);

    return $products;
}

function shop_cart(): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart)) {
        return [];
    }

    $cleanCart = [];
    foreach ($cart as $productId => $quantity) {
        if (is_string($productId) && preg_match('/^[a-zA-Z0-9_-]{1,80}$/', $productId)
            && (is_int($quantity) || ctype_digit((string) $quantity))) {
            $quantity = (int) $quantity;
            if ($quantity > 0 && $quantity <= 99) {
                $cleanCart[$productId] = $quantity;
            }
        }
    }

    $_SESSION['cart'] = $cleanCart;
    return $cleanCart;
}

function shop_cart_lines(PDO $pdo, array $cart): array
{
    $catalog = [];
    foreach (shop_products($pdo) as $product) {
        $catalog[(string) ($product['id'] ?? '')] = $product;
    }

    $lines = [];
    foreach ($cart as $productId => $quantity) {
        if (!isset($catalog[$productId])) {
            continue;
        }

        $product = $catalog[$productId];
        $unitPrice = isset($product['price']) ? (float) $product['price'] : null;
        $lines[] = [
            'id' => $productId,
            'name' => (string) ($product['name'] ?? ''),
            'image' => (string) ($product['image'] ?? ''),
            'category' => (string) ($product['category'] ?? ''),
            'price' => $unitPrice,
            'price_unit' => (string) ($product['price_unit'] ?? 'unit'),
            'quantity' => $quantity,
            'line_total' => $unitPrice === null ? null : round($unitPrice * $quantity, 2),
        ];
    }

    return $lines;
}

function shop_apply_pending_cart(PDO $pdo): ?string
{
    $pending = $_SESSION['pending_cart_item'] ?? null;
    unset($_SESSION['pending_cart_item']);
    if (!is_array($pending) || !isset($pending['product_id'], $pending['quantity'])) {
        return null;
    }

    $productId = $pending['product_id'];
    $quantity = $pending['quantity'];
    if (!is_string($productId) || !is_int($quantity) || $quantity < 1 || $quantity > 99) {
        return null;
    }

    $catalog = [];
    foreach (shop_products($pdo) as $product) {
        $catalog[(string) ($product['id'] ?? '')] = true;
    }
    if (!isset($catalog[$productId])) {
        $_SESSION['shop_flash'] = 'That product is no longer available. Please choose another product.';
        return null;
    }

    $cart = shop_cart();
    $cart[$productId] = min(99, ($cart[$productId] ?? 0) + $quantity);
    $_SESSION['cart'] = $cart;
    $_SESSION['shop_flash'] = 'The product was added to your shopping bag.';
    return ($pending['redirect_to'] ?? '') === 'checkout.php' ? 'checkout.php' : 'cart.php';
}

function shop_require_user(string $returnTo): void
{
    if (authenticated_user() === null) {
        header('Location: index.php?login=1&next=' . urlencode($returnTo));
        exit;
    }
}

function shop_format_amount(float $amount): string
{
    return '₹' . number_format($amount, 2);
}
