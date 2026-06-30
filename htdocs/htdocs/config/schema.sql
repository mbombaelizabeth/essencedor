-- ================================================================
--  Essence d'Or — MySQL Schema v2
--  C2C Perfume & Jewellery Marketplace
-- ================================================================

SET FOREIGN_KEY_CHECKS = 0;



-- ── ROLES (RBAC) ─────────────────────────────────────────────
CREATE TABLE roles (
    role_id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_name            VARCHAR(50)  NOT NULL UNIQUE,
    label                VARCHAR(80)  NOT NULL,
    description          TEXT,
    can_manage_users     TINYINT(1)   NOT NULL DEFAULT 0,
    can_manage_listings  TINYINT(1)   NOT NULL DEFAULT 0,
    can_manage_roles     TINYINT(1)   NOT NULL DEFAULT 0,
    can_view_reports     TINYINT(1)   NOT NULL DEFAULT 0,
    can_manage_settings  TINYINT(1)   NOT NULL DEFAULT 0,
    created_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO roles
    (role_name, label, description, can_manage_users, can_manage_listings, can_manage_roles, can_view_reports, can_manage_settings)
VALUES
    ('super_admin', 'Super Administrator', 'Full unrestricted access to all platform resources.',           1,1,1,1,1),
    ('admin',       'Administrator',       'Manages users and listings; views reports.',                    1,1,0,1,0),
    ('moderator',   'Moderator',           'Reviews and approves or rejects listings; flags content.',      0,1,0,1,0),
    ('seller',      'Seller',              'Creates and manages own listings; messages buyers.',             0,0,0,0,0),
    ('buyer',       'Buyer',               'Browses and purchases listings; leaves reviews.',               0,0,0,0,0);

-- ── USERS ─────────────────────────────────────────────────────
CREATE TABLE users (
    user_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id        INT UNSIGNED NOT NULL DEFAULT 5,
    first_name     VARCHAR(80)  NOT NULL,
    last_name      VARCHAR(80)  NOT NULL,
    username       VARCHAR(60)  NOT NULL UNIQUE,
    email          VARCHAR(200) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    phone          VARCHAR(24),
    bio            TEXT,
    location       VARCHAR(120),
    avg_rating     DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    total_sales    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    status         ENUM('active','suspended','banned') NOT NULL DEFAULT 'active',
    remember_token VARCHAR(120),
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(role_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- All demo passwords = "Password1!" (bcrypt cost 12)
INSERT INTO users (role_id, first_name, last_name, username, email, password_hash, location, avg_rating, total_sales, status) VALUES
(1, 'Elizabeth',    'Mbomba',    'site_owner',    'admin@essencedor.co.za',    '$2y$12$XxXxXxXxXxXxXxXxXxXxXe2hvW5nHC3Ul8KD0TLbpzITtXlOEOXXi', 'Johannesburg', 5.00,  0,  'active'),
(4, 'Naledi',  'Dlamini',  'parfumerie_za', 'naledi@mailtest.co.za',     '$2y$12$XxXxXxXxXxXxXxXxXxXxXe2hvW5nHC3Ul8KD0TLbpzITtXlOEOXXi', 'Johannesburg', 4.90, 18,  'active'),
(4, 'Thabo',   'Sithole',  'gold_gems_za',  'thabo@mailtest.co.za',      '$2y$12$XxXxXxXxXxXxXxXxXxXxXe2hvW5nHC3Ul8KD0TLbpzITtXlOEOXXi', 'Sandton',      4.70, 12,  'active'),
(4, 'Kgosi',   'Molefe',   'luxe_scents',   'kgosi@mailtest.co.za',      '$2y$12$XxXxXxXxXxXxXxXxXxXxXe2hvW5nHC3Ul8KD0TLbpzITtXlOEOXXi', 'Pretoria',     4.80, 9,   'active'),
(4, 'Ayanda',  'Cele',     'cape_luxe',     'ayanda@mailtest.co.za',     '$2y$12$XxXxXxXxXxXxXxXxXxXxXe2hvW5nHC3Ul8KD0TLbpzITtXlOEOXXi', 'Cape Town',    4.60, 6,   'active'),
(5, 'Zanele',  'Mokoena',  'zanele_m',      'zanele@mailtest.co.za',     '$2y$12$XxXxXxXxXxXxXxXxXxXxXe2hvW5nHC3Ul8KD0TLbpzITtXlOEOXXi', 'Durban',       0.00, 0,   'active'),
(5, 'Sipho',   'Nkosi',    'sipho_n',       'sipho@mailtest.co.za',      '$2y$12$XxXxXxXxXxXxXxXxXxXxXe2hvW5nHC3Ul8KD0TLbpzITtXlOEOXXi', 'Johannesburg', 0.00, 0,   'active'),
(3, 'Amara',   'Osei',     'amara_mod',     'amara@essencedor.co.za',    '$2y$12$XxXxXxXxXxXxXxXxXxXxXe2hvW5nHC3Ul8KD0TLbpzITtXlOEOXXi', 'Cape Town',    0.00, 0,   'active');

-- ── CATEGORIES ────────────────────────────────────────────────
CREATE TABLE categories (
    category_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id    INT UNSIGNED NULL,
    name         VARCHAR(100) NOT NULL,
    slug         VARCHAR(100) NOT NULL UNIQUE,
    description  TEXT,
    sort_order   TINYINT UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (parent_id) REFERENCES categories(category_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO categories (name, slug, description, sort_order) VALUES
('Perfume & Fragrance', 'perfume',   'Fragrances from verified sellers worldwide.',     1),
('Fine Jewellery',      'jewellery', 'Curated rings, necklaces, bracelets and more.',   2),
('Rings',               'rings',     'Gold, platinum and diamond rings.',                3),
('Necklaces',           'necklaces', 'Chains, pendants and statement necklaces.',        4),
('Bracelets',           'bracelets', 'Tennis bracelets, bangles and cuffs.',             5),
('Earrings',            'earrings',  'Drop, stud and hoop earrings.',                    6),
('Vintage Fragrance',   'vintage',   'Rare, discontinued and collector fragrances.',     7),
('Watches',             'watches',   'Luxury timepieces.',                               8);

-- ── LISTINGS ──────────────────────────────────────────────────
CREATE TABLE listings (
    listing_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seller_id        INT UNSIGNED NOT NULL,
    category_id      INT UNSIGNED NOT NULL,
    title            VARCHAR(255) NOT NULL,
    description      TEXT         NOT NULL,
    brand            VARCHAR(100),
    price            DECIMAL(10,2) UNSIGNED NOT NULL,
    condition_type   ENUM('new','like_new','excellent','good','fair') NOT NULL,
    fill_level       TINYINT UNSIGNED NULL    COMMENT 'Percentage full — fragrance only',
    volume_ml        SMALLINT UNSIGNED NULL   COMMENT 'Volume in ml — fragrance only',
    includes_box     TINYINT(1)   NOT NULL DEFAULT 0,
    material         VARCHAR(120) NULL        COMMENT 'Metal / material — jewellery only',
    weight_grams     DECIMAL(8,2) NULL,
    is_verified      TINYINT(1)   NOT NULL DEFAULT 0,
    status           ENUM('draft','pending','active','sold','rejected','archived') NOT NULL DEFAULT 'pending',
    views            INT UNSIGNED NOT NULL DEFAULT 0,
    wishlist_count   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id)   REFERENCES users(user_id)       ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(category_id),
    INDEX idx_status   (status),
    INDEX idx_category (category_id),
    INDEX idx_price    (price),
    FULLTEXT idx_search (title, description, brand)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO listings
    (seller_id, category_id, title, description, brand, price, condition_type, fill_level, volume_ml, includes_box, is_verified, status)
VALUES
(2,1,'Chanel Coco Mademoiselle EDP 100ml','A beautifully feminine fragrance in excellent condition. Original box included. Purchased from a Chanel counter in 2023. Batch code clearly visible on bottle base.','Chanel',2350.00,'excellent',85,100,1,1,'active'),
(4,1,'Tom Ford Rose Prick EDP 50ml','Factory sealed, never opened. Purchased as a gift — not to personal taste. Full 50 ml bottle with original cellophane and box.','Tom Ford',3900.00,'new',100,50,1,1,'active'),
(2,1,'Dior Miss Dior Blooming Bouquet EDT 75ml','Approximately 70% remaining. Fresh floral scent. Box in good condition with original packaging tissue.','Dior',1200.00,'good',70,75,1,0,'active'),
(4,7,'Guerlain Shalimar EdP Vintage 90ml','1980s bottle, approximately 60% full. Stored in a cool, dark space. A genuine collector piece with expected scent evolution.','Guerlain',4800.00,'good',60,90,0,1,'active'),
(3,1,'Yves Saint Laurent Black Opium EDP 90ml','Around 80% remaining. No box but batch code verifiable. Genuine bottle purchased from Woolworths Beauty 2022.','YSL',1150.00,'good',80,90,0,0,'active'),
(5,1,'Jo Malone Peony & Blush Suede Cologne 100ml','95% full, pump barely used. Original orange box, tissue and carrier bag included. Gift from London.','Jo Malone',2700.00,'like_new',95,100,1,1,'active'),
(3,2,'18K Rose Gold Tennis Bracelet','Set with 24 natural round-cut diamonds totalling approximately 0.80 ct. 18K rose gold hallmarked. 18 cm length. Original jeweller certificate included.','Shimansky',14500.00,'like_new',NULL,NULL,1,1,'active'),
(5,3,'GIA Certified Solitaire Diamond Ring 0.75ct','GIA certificate F/VS1 round brilliant, 0.75 ct. 18K yellow gold four-claw setting. Size L½ — resizing available from most goldsmiths. Original box and papers included.','Custom',27500.00,'excellent',NULL,NULL,1,1,'active'),
(2,4,'Cartier Love Necklace 18K Yellow Gold','Classic Cartier Love necklace in 18K yellow gold. Original pouch, box and purchase papers from Cartier Sandton City, 2021.','Cartier',18900.00,'like_new',NULL,NULL,1,1,'active'),
(3,5,'South Sea Pearl & Diamond Drop Earrings','12 mm South Sea pearls with 0.15 ct diamond surrounds. 18K white gold fittings. Seldom worn, in exceptional condition.','Custom',8750.00,'excellent',NULL,NULL,1,0,'active'),
(5,6,'Freshwater Pearl Stud Earrings 9mm','Classic round freshwater pearls on sterling silver posts. 9 mm diameter. Very lightly worn — purchased from Tiffany & Co 2022.','Tiffany & Co.',2100.00,'excellent',NULL,NULL,1,1,'active'),
(2,1,'Chanel No 5 EDP 50ml','Approximately 90% remaining. Authentic batch code. No box. Purchased from Edgars Red Square. A timeless fragrance in near-full condition.','Chanel',1800.00,'like_new',90,50,0,1,'active');

-- ── LISTING IMAGES ─────────────────────────────────────────────
CREATE TABLE listing_images (
    image_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    listing_id  INT UNSIGNED NOT NULL,
    image_url   VARCHAR(500) NOT NULL,
    is_primary  TINYINT(1)   NOT NULL DEFAULT 0,
    sort_order  TINYINT UNSIGNED NOT NULL DEFAULT 0,
    uploaded_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (listing_id) REFERENCES listings(listing_id) ON DELETE CASCADE,
    INDEX idx_listing (listing_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── TRANSACTIONS ──────────────────────────────────────────────
CREATE TABLE transactions (
    transaction_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    buyer_id          INT UNSIGNED NOT NULL,
    seller_id         INT UNSIGNED NOT NULL,
    listing_id        INT UNSIGNED NOT NULL,
    amount            DECIMAL(10,2) UNSIGNED NOT NULL,
    commission        DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0.00,
    seller_payout     DECIMAL(10,2) UNSIGNED NOT NULL DEFAULT 0.00,
    status            ENUM('pending','escrow','released','refunded','disputed') NOT NULL DEFAULT 'pending',
    pf_payment_id     VARCHAR(100)  COMMENT 'PayFast payment ID',
    pf_item_name      VARCHAR(255),
    shipping_address  TEXT,
    buyer_confirmed   TINYINT(1) NOT NULL DEFAULT 0   COMMENT 'Buyer confirmed receipt',
    escrow_released_at TIMESTAMP NULL,
    notes             TEXT,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id)   REFERENCES users(user_id),
    FOREIGN KEY (seller_id)  REFERENCES users(user_id),
    FOREIGN KEY (listing_id) REFERENCES listings(listing_id),
    INDEX idx_buyer  (buyer_id),
    INDEX idx_seller (seller_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── REVIEWS ───────────────────────────────────────────────────
CREATE TABLE reviews (
    review_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reviewer_id    INT UNSIGNED NOT NULL,
    seller_id      INT UNSIGNED NOT NULL,
    transaction_id INT UNSIGNED NOT NULL,
    rating         TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment        TEXT,
    is_flagged     TINYINT(1) NOT NULL DEFAULT 0,
    created_at     TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reviewer_id)    REFERENCES users(user_id),
    FOREIGN KEY (seller_id)      REFERENCES users(user_id),
    FOREIGN KEY (transaction_id) REFERENCES transactions(transaction_id),
    UNIQUE KEY unique_review (reviewer_id, transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── WISHLISTS ─────────────────────────────────────────────────
CREATE TABLE wishlists (
    wishlist_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    listing_id  INT UNSIGNED NOT NULL,
    added_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)    REFERENCES users(user_id)    ON DELETE CASCADE,
    FOREIGN KEY (listing_id) REFERENCES listings(listing_id) ON DELETE CASCADE,
    UNIQUE KEY unique_wish (user_id, listing_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── MESSAGES ──────────────────────────────────────────────────
CREATE TABLE messages (
    message_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_id   INT UNSIGNED NOT NULL,
    receiver_id INT UNSIGNED NOT NULL,
    listing_id  INT UNSIGNED NULL,
    body        TEXT         NOT NULL,
    is_read     TINYINT(1)   NOT NULL DEFAULT 0,
    sent_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id)   REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (listing_id)  REFERENCES listings(listing_id) ON DELETE SET NULL,
    INDEX idx_receiver (receiver_id),
    INDEX idx_sender   (sender_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── AUDIT LOGS ────────────────────────────────────────────────
CREATE TABLE audit_logs (
    log_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT UNSIGNED NOT NULL,
    action      VARCHAR(80)  NOT NULL,
    target_type VARCHAR(40),
    target_id   INT UNSIGNED,
    details     TEXT,
    ip_address  VARCHAR(45),
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(user_id),
    INDEX idx_admin  (admin_id),
    INDEX idx_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── PAYFAST ITN LOG ───────────────────────────────────────────
CREATE TABLE payfast_itn_log (
    itn_id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_id  INT UNSIGNED NULL,
    pf_payment_id   VARCHAR(100),
    payment_status  VARCHAR(40),
    amount_gross    DECIMAL(10,2),
    raw_post        TEXT,
    ip_address      VARCHAR(45),
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(transaction_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
