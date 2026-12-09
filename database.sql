CREATE DATABASE IF NOT EXISTS aurelia_exports
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE aurelia_exports;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    job_title VARCHAR(120) NOT NULL,
    company VARCHAR(160) NOT NULL,
    business_type VARCHAR(40) NOT NULL,
    email VARCHAR(254) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    country VARCHAR(100) NOT NULL,
    website VARCHAR(255) NULL,
    requirements TEXT NULL,
    password VARCHAR(255) NOT NULL
        COMMENT 'Local educational demo only: stores the password as entered; never use a real or reused password.',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE users
    MODIFY password VARCHAR(255) NOT NULL
    COMMENT 'Local educational demo only: stores the password as entered; never use a real or reused password.';

SET @users_is_active_column_exists = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'is_active'
);
SET @users_is_active_migration = IF(
    @users_is_active_column_exists = 0,
    'ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER password',
    'SELECT 1'
);
PREPARE users_is_active_stmt FROM @users_is_active_migration;
EXECUTE users_is_active_stmt;
DEALLOCATE PREPARE users_is_active_stmt;

CREATE TABLE IF NOT EXISTS user_interests (
    user_id BIGINT UNSIGNED NOT NULL,
    product VARCHAR(40) NOT NULL,
    PRIMARY KEY (user_id, product),
    CONSTRAINT user_interests_user_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_prices (
    product_id VARCHAR(80) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO product_prices (product_id, price) VALUES
    ('organic-brown-rice', 120.00),
    ('extra-long-cotton', 260.00),
    ('organic-cotton-yarn', 450.00),
    ('bio-npk-fertilizer', 80.00),
    ('seaweed-liquid-fertilizer', 250.00);

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_code VARCHAR(40) NOT NULL,
    checkout_token CHAR(64) NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    customer_name VARCHAR(120) NOT NULL,
    customer_phone VARCHAR(30) NOT NULL,
    delivery_address VARCHAR(500) NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    postal_code VARCHAR(20) NOT NULL,
    total_amount DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(30) NOT NULL,
    payment_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
    order_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY orders_code_unique (order_code),
    UNIQUE KEY orders_checkout_token_unique (checkout_token),
    KEY orders_user_created (user_id, created_at),
    CONSTRAINT orders_user_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id VARCHAR(80) NOT NULL,
    product_name VARCHAR(160) NOT NULL,
    product_image VARCHAR(1000) NOT NULL,
    unit_price DECIMAL(12,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    line_total DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (id),
    KEY order_items_order (order_id),
    CONSTRAINT order_items_order_fk
        FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inquiries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    customer_name VARCHAR(120) NOT NULL,
    company VARCHAR(160) NULL,
    email VARCHAR(254) NOT NULL,
    product_id VARCHAR(80) NULL,
    product_name VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    inquiry_status VARCHAR(20) NOT NULL DEFAULT 'New',
    quote_price VARCHAR(160) NULL,
    minimum_order_quantity VARCHAR(160) NULL,
    quote_sent_at TIMESTAMP NULL DEFAULT NULL,
    submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY inquiries_user_date (user_id, submitted_at),
    KEY inquiries_date (submitted_at),
    CONSTRAINT inquiries_user_fk
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @inquiries_quote_price_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inquiries' AND COLUMN_NAME = 'quote_price'
);
SET @inquiries_quote_price_migration = IF(
    @inquiries_quote_price_exists = 0,
    'ALTER TABLE inquiries ADD COLUMN quote_price VARCHAR(160) NULL AFTER inquiry_status',
    'SELECT 1'
);
PREPARE inquiries_quote_price_stmt FROM @inquiries_quote_price_migration;
EXECUTE inquiries_quote_price_stmt;
DEALLOCATE PREPARE inquiries_quote_price_stmt;

SET @inquiries_moq_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inquiries' AND COLUMN_NAME = 'minimum_order_quantity'
);
SET @inquiries_moq_migration = IF(
    @inquiries_moq_exists = 0,
    'ALTER TABLE inquiries ADD COLUMN minimum_order_quantity VARCHAR(160) NULL AFTER quote_price',
    'SELECT 1'
);
PREPARE inquiries_moq_stmt FROM @inquiries_moq_migration;
EXECUTE inquiries_moq_stmt;
DEALLOCATE PREPARE inquiries_moq_stmt;

SET @inquiries_quote_sent_at_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'inquiries' AND COLUMN_NAME = 'quote_sent_at'
);
SET @inquiries_quote_sent_at_migration = IF(
    @inquiries_quote_sent_at_exists = 0,
    'ALTER TABLE inquiries ADD COLUMN quote_sent_at TIMESTAMP NULL DEFAULT NULL AFTER minimum_order_quantity',
    'SELECT 1'
);
PREPARE inquiries_quote_sent_at_stmt FROM @inquiries_quote_sent_at_migration;
EXECUTE inquiries_quote_sent_at_stmt;
DEALLOCATE PREPARE inquiries_quote_sent_at_stmt;
