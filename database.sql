-- ============================================================
-- E-Commerce Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS ecommerce_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce_db;

-- Users
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    phone       VARCHAR(20),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories
CREATE TABLE categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    slug        VARCHAR(120) NOT NULL UNIQUE,
    image       VARCHAR(255),
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Wilayas (Algerian delivery zones)
CREATE TABLE wilayas (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    delivery_price  DECIMAL(10,2) NOT NULL DEFAULT 0.00
);

-- Products
CREATE TABLE products (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    category_id     INT,
    name            VARCHAR(200) NOT NULL,
    slug            VARCHAR(220) NOT NULL UNIQUE,
    description     TEXT,
    price           DECIMAL(10,2) NOT NULL,
    discount        DECIMAL(5,2) DEFAULT 0,
    stock           INT DEFAULT 0,
    is_featured     TINYINT(1) DEFAULT 0,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Product Images
CREATE TABLE product_images (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    image_path  VARCHAR(255) NOT NULL,
    is_primary  TINYINT(1) DEFAULT 0,
    sort_order  INT DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Product Variants
CREATE TABLE product_variants (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    name        VARCHAR(100) NOT NULL,
    value       VARCHAR(100) NOT NULL,
    price_mod   DECIMAL(10,2) DEFAULT 0,
    stock       INT DEFAULT 0,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Cart (database cart for logged-in users)
CREATE TABLE cart (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    product_id  INT NOT NULL,
    variant_id  INT,
    quantity    INT NOT NULL DEFAULT 1,
    added_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (variant_id) REFERENCES product_variants(id) ON DELETE SET NULL,
    UNIQUE KEY unique_user_product_variant (user_id, product_id, variant_id)
);

-- Wishlist
CREATE TABLE wishlist (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    product_id  INT NOT NULL,
    added_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id)
);

-- Orders
CREATE TABLE orders (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT,
    order_number    VARCHAR(30) NOT NULL UNIQUE,
    full_name       VARCHAR(150) NOT NULL,
    email           VARCHAR(150) NOT NULL,
    phone           VARCHAR(20) NOT NULL,
    address         TEXT NOT NULL,
    wilaya_id       INT NOT NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    delivery_price  DECIMAL(10,2) NOT NULL,
    total_price     DECIMAL(10,2) NOT NULL,
    status          ENUM('pending','confirmed','shipped','delivered','cancelled') DEFAULT 'pending',
    notes           TEXT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (wilaya_id) REFERENCES wilayas(id)
);

-- Order Items
CREATE TABLE order_items (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    order_id    INT NOT NULL,
    product_id  INT,
    variant_id  INT,
    name        VARCHAR(200) NOT NULL,
    price       DECIMAL(10,2) NOT NULL,
    quantity    INT NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- Reviews
CREATE TABLE reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    user_id     INT,
    author_name VARCHAR(100) NOT NULL,
    rating      TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment     TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ============================================================
-- SEED DATA
-- ============================================================

INSERT INTO categories (name, slug, image) VALUES
('Electronics',   'electronics',   'assets/images/cat-electronics.jpg'),
('Clothing',      'clothing',      'assets/images/cat-clothing.jpg'),
('Home & Garden', 'home-garden',   'assets/images/cat-home.jpg'),
('Sports',        'sports',        'assets/images/cat-sports.jpg'),
('Books',         'books',         'assets/images/cat-books.jpg'),
('Beauty',        'beauty',        'assets/images/cat-beauty.jpg');

INSERT INTO wilayas (name, delivery_price) VALUES
('Adrar', 800), ('Chlef', 400), ('Laghouat', 600), ('Oum El Bouaghi', 450),
('Batna', 450), ('Béjaïa', 400), ('Biskra', 500), ('Béchar', 750),
('Blida', 350), ('Bouira', 380), ('Tamanrasset', 900), ('Tébessa', 500),
('Tlemcen', 450), ('Tiaret', 450), ('Tizi Ouzou', 380), ('Alger', 300),
('Djelfa', 500), ('Jijel', 420), ('Sétif', 420), ('Saïda', 500),
('Skikda', 430), ('Sidi Bel Abbès', 450), ('Annaba', 430), ('Guelma', 430),
('Constantine', 400), ('Médéa', 380), ('Mostaganem', 430), ('M''Sila', 480),
('Mascara', 450), ('Ouargla', 650), ('Oran', 380), ('El Bayadh', 600),
('Illizi', 950), ('Bordj Bou Arréridj', 430), ('Boumerdès', 350), ('El Tarf', 450),
('Tindouf', 900), ('Tissemsilt', 500), ('El Oued', 600), ('Khenchela', 480),
('Souk Ahras', 450), ('Tipaza', 350), ('Mila', 440), ('Aïn Defla', 400),
('Naâma', 600), ('Aïn Témouchent', 450), ('Ghardaïa', 600), ('Relizane', 430),
('Timimoun', 800), ('Bordj Badji Mokhtar', 950), ('Ouled Djellal', 600),
('Béni Abbès', 800), ('In Salah', 900), ('In Guezzam', 950),
('Touggourt', 650), ('Djanet', 950), ('M''Ghair', 600), ('El Meniaa', 700);

INSERT INTO products (category_id, name, slug, description, price, discount, stock, is_featured) VALUES
(1, 'Wireless Noise-Cancelling Headphones', 'wireless-noise-cancelling-headphones',
 'Premium over-ear headphones with active noise cancellation, 30-hour battery life, and Hi-Res audio support. Perfect for music lovers and remote workers alike.',
 12500.00, 15, 45, 1),
(1, 'Smartphone Pro 128GB', 'smartphone-pro-128gb',
 'Latest flagship smartphone with 6.7" AMOLED display, 108MP camera, 5G connectivity and all-day battery.',
 89000.00, 10, 20, 1),
(1, 'Mechanical Gaming Keyboard', 'mechanical-gaming-keyboard',
 'RGB backlit mechanical keyboard with tactile switches, N-key rollover, and aluminium frame.',
 7500.00, 0, 60, 0),
(2, 'Premium Cotton T-Shirt', 'premium-cotton-t-shirt',
 '100% organic cotton t-shirt with a modern slim fit. Available in multiple colors and sizes.',
 2200.00, 20, 200, 1),
(2, 'Slim-Fit Chino Pants', 'slim-fit-chino-pants',
 'Classic slim-fit chino trousers made from stretch cotton blend. Perfect for casual and smart-casual occasions.',
 4500.00, 0, 80, 0),
(3, 'Minimalist Desk Lamp', 'minimalist-desk-lamp',
 'LED desk lamp with touch control, 5 brightness levels, USB charging port and flexible gooseneck arm.',
 3800.00, 10, 35, 1),
(3, 'Ceramic Coffee Mug Set', 'ceramic-coffee-mug-set',
 'Set of 4 hand-crafted ceramic coffee mugs. Microwave and dishwasher safe. Each mug holds 350ml.',
 1800.00, 0, 120, 0),
(4, 'Yoga Mat Premium', 'yoga-mat-premium',
 'Non-slip eco-friendly yoga mat, 6mm thick with alignment lines. Includes carrying strap.',
 3200.00, 5, 55, 1),
(5, 'Clean Code Book', 'clean-code-book',
 'A handbook of agile software craftsmanship by Robert C. Martin. Essential reading for developers.',
 1500.00, 0, 40, 0),
(6, 'Vitamin C Serum', 'vitamin-c-serum',
 'Brightening facial serum with 20% Vitamin C, hyaluronic acid and vitamin E. Reduces dark spots and boosts collagen.',
 2800.00, 25, 90, 1);

INSERT INTO product_images (product_id, image_path, is_primary, sort_order) VALUES
(1, 'assets/images/products/headphones-1.jpg', 1, 1),
(1, 'assets/images/products/headphones-2.jpg', 0, 2),
(2, 'assets/images/products/phone-1.jpg', 1, 1),
(2, 'assets/images/products/phone-2.jpg', 0, 2),
(3, 'assets/images/products/keyboard-1.jpg', 1, 1),
(4, 'assets/images/products/tshirt-1.jpg', 1, 1),
(4, 'assets/images/products/tshirt-2.jpg', 0, 2),
(5, 'assets/images/products/pants-1.jpg', 1, 1),
(6, 'assets/images/products/lamp-1.jpg', 1, 1),
(7, 'assets/images/products/mugs-1.jpg', 1, 1),
(8, 'assets/images/products/yoga-1.jpg', 1, 1),
(9, 'assets/images/products/book-1.jpg', 1, 1),
(10, 'assets/images/products/serum-1.jpg', 1, 1);

INSERT INTO product_variants (product_id, name, value, price_mod, stock) VALUES
(1, 'Color', 'Black',  0,    20),
(1, 'Color', 'White',  0,    15),
(1, 'Color', 'Silver', 500,  10),
(4, 'Size',  'S',      0,    50),
(4, 'Size',  'M',      0,    70),
(4, 'Size',  'L',      0,    50),
(4, 'Size',  'XL',     0,    30),
(4, 'Color', 'White',  0,    80),
(4, 'Color', 'Black',  0,    60),
(4, 'Color', 'Navy',   0,    60),
(5, 'Size',  '30x32',  0,    20),
(5, 'Size',  '32x32',  0,    25),
(5, 'Size',  '34x32',  0,    20),
(5, 'Size',  '36x32',  0,    15),
(8, 'Color', 'Purple', 0,    20),
(8, 'Color', 'Blue',   0,    20),
(8, 'Color', 'Black',  0,    15);

INSERT INTO reviews (product_id, author_name, rating, comment) VALUES
(1, 'Ahmed B.',   5, 'Excellent sound quality! The noise cancellation is superb.'),
(1, 'Sara M.',    4, 'Very comfortable for long sessions. Battery lasts long.'),
(1, 'Karim D.',   5, 'Best headphones I have ever owned. Worth every dinar.'),
(2, 'Youcef A.',  5, 'Amazing phone, fast and great camera!'),
(2, 'Leila K.',   4, 'Love the screen and the speed, highly recommended.'),
(4, 'Nadia R.',   5, 'Great quality t-shirt, very soft and comfortable.'),
(6, 'Omar S.',    4, 'Nice lamp, perfect for my home office setup.'),
(8, 'Fatima Z.',  5, 'Perfect yoga mat, non-slip and easy to carry around.'),
(10, 'Amina T.', 5, 'My skin improved significantly after 2 weeks of use!');
