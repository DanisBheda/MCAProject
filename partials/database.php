<?php
function database_connection(): PDO
{
    $host = getenv('AURELIA_DB_HOST') ?: '127.0.0.1';
    $database = getenv('AURELIA_DB_NAME') ?: 'aurelia_exports';
    $username = getenv('AURELIA_DB_USER') ?: 'root';
    $password = getenv('AURELIA_DB_PASSWORD') ?: '';
    $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";

    return new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function ensure_user_status_column(PDO $pdo): void
{
    $column = $pdo->query("SHOW COLUMNS FROM users LIKE 'is_active'")->fetch();
    if ($column !== false) {
        return;
    }

    try {
        $pdo->exec('ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER password');
    } catch (PDOException $exception) {
        $column = $pdo->query("SHOW COLUMNS FROM users LIKE 'is_active'")->fetch();
        if ($column === false) {
            throw $exception;
        }
    }
}

function ensure_inquiry_quote_columns(PDO $pdo): void
{
    $columns = [
        'quote_price' => 'ALTER TABLE inquiries ADD COLUMN quote_price VARCHAR(160) NULL AFTER inquiry_status',
        'minimum_order_quantity' => 'ALTER TABLE inquiries ADD COLUMN minimum_order_quantity VARCHAR(160) NULL AFTER quote_price',
        'quote_sent_at' => 'ALTER TABLE inquiries ADD COLUMN quote_sent_at TIMESTAMP NULL DEFAULT NULL AFTER minimum_order_quantity',
    ];

    foreach ($columns as $name => $migration) {
        $column = $pdo->query("SHOW COLUMNS FROM inquiries LIKE " . $pdo->quote($name))->fetch();
        if ($column !== false) {
            continue;
        }

        try {
            $pdo->exec($migration);
        } catch (PDOException $exception) {
            $column = $pdo->query("SHOW COLUMNS FROM inquiries LIKE " . $pdo->quote($name))->fetch();
            if ($column === false) {
                throw $exception;
            }
        }
    }
}
