-- =====================================================
-- NeoCraft Market — Full Database Schema & Seed Data
-- 10 Related Tables + Realistic English Test Data
-- =====================================================
DROP DATABASE IF EXISTS neocraft_market;
CREATE DATABASE neocraft_market CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE neocraft_market;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS wishlist, cart_items, reviews, payments, order_items, orders, shipping_addresses, products, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users table (role: buyer / seller / admin)
CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  first_name    VARCHAR(50)  NOT NULL,
  last_name     VARCHAR(50)  NOT NULL,
  email         VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone         VARCHAR(20)  NULL,
  birth_date    DATE         NULL,
  photo         VARCHAR(255) NULL,
  role          ENUM('buyer','seller','admin') NOT NULL DEFAULT 'buyer',
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_role (role)
) ENGINE=InnoDB;

-- 2. Categories table
CREATE TABLE categories (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(60)  NOT NULL UNIQUE,
  description VARCHAR(255) NULL
) ENGINE=InnoDB;

-- 3. Products table
CREATE TABLE products (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  seller_id   INT           NOT NULL,
  category_id INT           NOT NULL,
  name        VARCHAR(150)  NOT NULL,
  description TEXT          NOT NULL,
  features    VARCHAR(500)  NULL,
  price       DECIMAL(10,2) NOT NULL CHECK (price > 0),
  stock       INT           NOT NULL DEFAULT 0 CHECK (stock >= 0),
  image       VARCHAR(255)  NOT NULL,
  created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (seller_id)   REFERENCES users(id)      ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  INDEX idx_products_category (category_id),
  INDEX idx_products_price (price),
  INDEX idx_products_name (name)
) ENGINE=InnoDB;

-- 4. Shipping addresses table
CREATE TABLE shipping_addresses (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT          NOT NULL,
  full_name    VARCHAR(100) NOT NULL,
  phone        VARCHAR(20)  NOT NULL,
  city         VARCHAR(60)  NOT NULL,
  address_line VARCHAR(200) NOT NULL,
  postal_code  VARCHAR(12)  NULL,
  is_default   TINYINT(1)   NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 5. Orders table
CREATE TABLE orders (
  id                  INT AUTO_INCREMENT PRIMARY KEY,
  user_id             INT           NOT NULL,
  shipping_address_id INT           NULL,
  status              ENUM('pending','confirmed','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  total_amount        DECIMAL(10,2) NOT NULL CHECK (total_amount >= 0),
  comment             VARCHAR(255)  NULL,
  created_at          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)             REFERENCES users(id)              ON DELETE CASCADE,
  FOREIGN KEY (shipping_address_id) REFERENCES shipping_addresses(id) ON DELETE SET NULL,
  INDEX idx_orders_user (user_id),
  INDEX idx_orders_status (status),
  INDEX idx_orders_created (created_at)
) ENGINE=InnoDB;

-- 6. Order items table
CREATE TABLE order_items (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  order_id   INT           NOT NULL,
  product_id INT           NOT NULL,
  quantity   INT           NOT NULL CHECK (quantity > 0),
  unit_price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
  INDEX idx_items_order (order_id),
  INDEX idx_items_product (product_id)
) ENGINE=InnoDB;

-- 7. Payments table
CREATE TABLE payments (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT           NOT NULL UNIQUE,
  method   ENUM('card','cash') NOT NULL,
  amount   DECIMAL(10,2) NOT NULL,
  status   ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending',
  paid_at  DATETIME      NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Reviews table
CREATE TABLE reviews (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT      NOT NULL,
  user_id    INT      NOT NULL,
  rating     TINYINT  NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment    VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  UNIQUE KEY uq_review (product_id, user_id)
) ENGINE=InnoDB;

-- 9. Cart items table
CREATE TABLE cart_items (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  user_id    INT NOT NULL,
  product_id INT NOT NULL,
  quantity   INT NOT NULL DEFAULT 1 CHECK (quantity > 0),
  added_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_cart (user_id, product_id)
) ENGINE=InnoDB;

-- 10. Wishlist table
CREATE TABLE wishlist (
  user_id    INT NOT NULL,
  product_id INT NOT NULL,
  added_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, product_id),
  FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (id, first_name, last_name, email, password_hash, phone, birth_date, photo, role, created_at) VALUES
(1, 'Admin',  'NeoCraft',  'admin@neocraft.kz',  '$2y$10$7vDL5sZyqDF3AHqpACHkpeEA5nWLsuTNhgD/4s0Dq3Dk8HlrYN4Vm', '+77010000001', '1999-05-10', 'images/avatar.jpg', 'admin',  '2026-08-01 09:00:00'),
(2, 'Alex',   'Mercer',    'alex@neocraft.kz',   '$2y$10$/bNKc2glLAWLmOGDdVNoreTGe//DdpyJ7MGpwMI/vFExhvKbqyxuS', '+77010000002', '2001-03-15', 'images/avatar.jpg', 'seller', '2026-08-05 11:20:00'),
(3, 'Elena',  'Vance',     'elena@neocraft.kz',  '$2y$10$/bNKc2glLAWLmOGDdVNoreTGe//DdpyJ7MGpwMI/vFExhvKbqyxuS', '+77010000003', '2002-07-22', 'images/avatar.jpg', 'seller', '2026-08-10 14:30:00'),
(4, 'Margo',  'Akhmetova', 'student@email.com',  '$2y$10$/bNKc2glLAWLmOGDdVNoreTGe//DdpyJ7MGpwMI/vFExhvKbqyxuS', '+77011234567', '2005-04-12', 'images/avatar.jpg', 'buyer',  '2026-08-15 10:00:00'),
(5, 'Daniel', 'Kim',       'daniel@email.com',   '$2y$10$/bNKc2glLAWLmOGDdVNoreTGe//DdpyJ7MGpwMI/vFExhvKbqyxuS', '+77021112233', '2004-11-03', 'images/avatar.jpg', 'buyer',  '2026-09-01 16:45:00'),
(6, 'Sofia',  'Chen',      'sofia@email.com',    '$2y$10$/bNKc2glLAWLmOGDdVNoreTGe//DdpyJ7MGpwMI/vFExhvKbqyxuS', '+77059998877', '2003-01-28', 'images/avatar.jpg', 'buyer',  '2026-09-12 12:15:00');
INSERT INTO categories (id, name, description) VALUES
(1, 'Gadgets',      'Custom mechanical keyboards, desk lamps, and tech accessories'),
(2, 'Handmade',     'Artisan crafted home decor, candles, ceramics, and leather goods'),
(3, 'Indie Brands', 'Limited edition streetwear, apparel, and bags by independent designers'),
(4, 'Digital',      '3D models, UI kits, pixel art assets, and digital templates');

INSERT INTO products (id, seller_id, category_id, name, description, features, price, stock, image) VALUES
(1,  2, 1, 'Custom Mechanical Keyboard', 'Hot-swappable 75% mechanical keyboard with gasket mount and RGB backlight.', 'Gasket Mount, Hot-Swap PCB, PBT Keycaps, USB-C', 89.00, 15, 'images/products/product-1.jpg'),
(2,  3, 2, 'Handmade Soy Candle Set', 'Set of 3 natural soy wax scented candles with lavender, vanilla, and cedarwood notes.', '100% Soy Wax, 40h Burn Time, Cotton Wick, Eco Box', 24.00, 30, 'images/products/product-2.jpg'),
(3,  3, 3, 'Neon Streetwear Hoodie', 'Heavyweight oversized cotton hoodie featuring cyberpunk reflective print.', '450 GSM Cotton, Reflective Print, Oversized Fit', 55.00, 20, 'images/products/product-3.jpg'),
(4,  2, 4, 'Pixel Art Asset Pack', 'Over 500 retro 16-bit sprites, tilesets, and character animations for indie games.', '500+ Sprites, PNG & Aseprite, Commercial License', 12.00, 99, 'images/products/product-4.jpg'),
(5,  2, 1, 'RGB Sunset Desk Lamp', 'Minimalist aluminum smart ambient lamp with 16 million colors and app control.', 'App Control, Aluminum Body, USB Powered, Dimmable', 38.00, 25, 'images/products/product-5.jpg'),
(6,  3, 2, 'Walnut Wood Phone Stand', 'Hand-carved solid American walnut desk dock compatible with all smartphones.', 'Solid Walnut, Natural Oil Finish, Cable Slot', 19.00, 40, 'images/products/product-6.jpg'),
(7,  2, 4, 'Low-Poly 3D Sci-Fi Kit', 'Modular 3D space station assets ready for Blender, Unity, and Unreal Engine.', 'FBX/OBJ/Blend, PBR Textures, 120 Meshes', 29.00, 99, 'images/products/product-7.jpg'),
(8,  3, 2, 'Merino Wool Knit Scarf', 'Ultra-soft hand-knitted merino wool winter scarf in deep space purple.', '100% Merino Wool, Hypoallergenic, Handmade', 34.00, 18, 'images/products/product-8.jpg'),
(9,  3, 2, 'Ceramic Espresso Mug Set', 'Pair of speckled stoneware ceramic mugs crafted on a potter wheel.', '250ml Capacity, Dishwasher Safe, Lead-Free Glaze', 28.00, 22, 'images/products/product-9.jpg'),
(10, 2, 1, 'Transparent Wireless Mouse', 'Ergonomic dual-mode Bluetooth & 2.4G wireless mouse with clear magnetic shell.', 'Silent Clicks, USB-C Rechargeable, 4000 DPI', 45.00, 35, 'images/products/product-10.jpg'),
(11, 3, 3, 'Cyberpunk Crossbody Bag', 'Waterproof techwear tactical sling bag with magnetic FIDLOCK buckles.', 'Cordura Fabric, Waterproof Zippers, Tablet Sleeve', 64.00, 14, 'images/products/product-11.jpg'),
(12, 3, 2, 'Full-Grain Leather Journal', 'Refillable A5 vintage leather notebook with 200 pages of thick cotton paper.', 'Genuine Leather, 120gsm Paper, Brass Clasp', 32.00, 28, 'images/products/product-12.jpg'),
(13, 2, 4, 'Glassmorphism UI Design Kit', 'Complete Figma design system with 200+ modern Bento grid and glass components.', 'Figma Auto-Layout, Dark & Light Mode, 40 Screens', 18.00, 99, 'images/products/product-13.jpg'),
(14, 3, 3, 'Indie Graphic Tote Bag', 'Organic heavy canvas everyday tote bag with original screen-printed artwork.', '100% Organic Cotton, Inner Pocket, Reinforced Straps', 22.00, 50, 'images/products/product-14.jpg'),
(15, 2, 1, 'Hi-Fi Studio Gaming Headset', 'Open-back planar magnetic headphones with detachable noise-canceling boom mic.', '50mm Drivers, Memory Foam Pads, Braided Cable', 135.00, 10, 'images/products/product-15.jpg'),
(16, 2, 4, 'Synthwave Sample Pack', 'Royalty-free analog synth loops, drum one-shots, and MIDI files for producers.', '24-Bit WAV, 150 Loops, 80 MIDI Files', 15.00, 99, 'images/products/product-16.jpg');

INSERT INTO shipping_addresses (id, user_id, full_name, phone, city, address_line, postal_code, is_default) VALUES
(1, 4, 'Margo Akhmetova', '+77011234567', 'Almaty', 'Abay Ave 44, Apt 12', '050000', 1),
(2, 5, 'Daniel Kim',      '+77021112233', 'Astana', 'Mangilik El 55, Apt 8', '010000', 1),
(3, 6, 'Sofia Chen',      '+77059998877', 'Almaty', 'Dostyk Ave 105, Apt 34', '050010', 1);

INSERT INTO orders (id, user_id, shipping_address_id, status, total_amount, comment, created_at) VALUES
(1, 4, 1, 'delivered', 113.00, 'Please call before delivery', '2026-08-20 14:00:00'),
(2, 4, 1, 'confirmed',  58.00, 'Gift wrap if possible',       '2026-09-25 11:30:00'),
(3, 5, 2, 'shipped',   119.00, NULL,                          '2026-09-28 17:15:00'),
(4, 5, 2, 'delivered', 224.00, 'Leave at the reception',      '2026-10-10 09:40:00'),
(5, 6, 3, 'delivered', 146.00, NULL,                          '2026-10-30 19:00:00'),
(6, 4, 1, 'pending',    47.00, NULL,                          '2026-11-10 13:20:00'),
(7, 5, 2, 'cancelled',  56.00, 'Ordered wrong color',         '2026-11-24 15:10:00');

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
(1, 1,  1, 89.00),
(1, 4,  2, 12.00),
(2, 2,  1, 24.00),
(2, 8,  1, 34.00),
(3, 3,  1, 55.00),
(3, 11, 1, 64.00),
(4, 15, 1, 135.00),
(4, 1,  1, 89.00),
(5, 1,  1, 89.00),
(5, 5,  1, 38.00),
(5, 6,  1, 19.00),
(6, 13, 1, 18.00),
(6, 7,  1, 29.00),
(7, 9,  2, 28.00);

INSERT INTO payments (order_id, method, amount, status, paid_at) VALUES
(1, 'card', 113.00, 'paid',    '2026-08-20 14:01:00'),
(2, 'card',  58.00, 'paid',    '2026-09-25 11:31:00'),
(3, 'cash', 119.00, 'pending', NULL),
(4, 'card', 224.00, 'paid',    '2026-10-10 09:41:00'),
(5, 'card', 146.00, 'paid',    '2026-10-30 19:01:00'),
(6, 'cash',  47.00, 'pending', NULL),
(7, 'card',  56.00, 'failed',  NULL);

INSERT INTO reviews (product_id, user_id, rating, comment, created_at) VALUES
(1,  4, 5, 'Amazing mechanical keyboard, the gasket sound and feel are incredible!', '2026-08-20 18:00:00'),
(4,  4, 4, 'High quality pixel sprites, fit perfectly into our indie game project.', '2026-08-21 10:00:00'),
(2,  4, 5, 'The candles smell wonderful, bought them as a gift and loved the packaging.', '2026-09-25 16:00:00'),
(8,  4, 5, 'Super soft and warm merino scarf, the color is gorgeous.', '2026-09-25 16:05:00'),
(3,  5, 4, 'Great fabric quality, runs slightly oversized which I like.', '2026-09-28 20:00:00'),
(11, 5, 4, 'Awesome tactical bag, waterproof zippers work great in rain.', '2026-09-28 20:10:00'),
(15, 5, 5, 'Studio-grade audio quality and very comfortable ear pads.', '2026-10-10 15:00:00'),
(1,  5, 5, 'Became my daily driver keyboard for coding and gaming.', '2026-10-12 10:00:00'),
(1,  6, 4, 'Solid build quality, totally worth the price.', '2026-10-30 21:00:00'),
(5,  6, 5, 'The sunset lamp creates such a cozy vibe in my workspace.', '2026-10-30 21:05:00'),
(6,  6, 4, 'Sturdy walnut stand, holds my phone securely on the desk.', '2026-10-30 21:10:00'),
(13, 4, 5, 'This Glassmorphism UI kit saved me days of Figma work.', '2026-11-10 18:00:00'),
(9,  5, 4, 'Beautiful handmade espresso mugs, nice texture.', '2026-11-25 10:00:00');

INSERT INTO cart_items (user_id, product_id, quantity) VALUES
(4, 5, 1),
(4, 10, 1);

INSERT INTO wishlist (user_id, product_id) VALUES
(4, 15),
(4, 11),
(5, 7),
(6, 12);