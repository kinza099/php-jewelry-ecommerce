-- ============================================================================
-- Aurélia Fine Jewelry — Production MySQL Schema & Seed Data
-- Engine: InnoDB | Charset: utf8mb4
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `aurelia_jewelry`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `aurelia_jewelry`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `wishlist`;
DROP TABLE IF EXISTS `custom_inquiries`;
DROP TABLE IF EXISTS `jewelry_items`;
DROP TABLE IF EXISTS `collections`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(180) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(40) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `postal_code` VARCHAR(30) DEFAULT NULL,
  `country` VARCHAR(100) NOT NULL DEFAULT 'United States',
  `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Collections
-- ----------------------------------------------------------------------------
CREATE TABLE `collections` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(120) NOT NULL,
  `tagline` VARCHAR(180) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `image_url` VARCHAR(500) DEFAULT NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_collections_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Jewelry Items
-- ----------------------------------------------------------------------------
CREATE TABLE `jewelry_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `collection_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(160) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `sku` VARCHAR(50) NOT NULL,
  `category` ENUM('Rings', 'Necklaces', 'Earrings', 'Bracelets', 'Bridal & Engagement') NOT NULL,
  `metal_type` VARCHAR(80) NOT NULL,
  `karat` VARCHAR(30) NOT NULL,
  `gemstone` VARCHAR(80) NOT NULL,
  `carat_weight` VARCHAR(40) DEFAULT NULL,
  `weight_grams` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `price` DECIMAL(10,2) NOT NULL,
  `stock` INT NOT NULL DEFAULT 0,
  `short_description` VARCHAR(280) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `care_instructions` TEXT DEFAULT NULL,
  `image_url` VARCHAR(500) NOT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `is_bestseller` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jewelry_slug` (`slug`),
  UNIQUE KEY `uq_jewelry_sku` (`sku`),
  KEY `idx_jewelry_collection` (`collection_id`),
  KEY `idx_jewelry_metal` (`metal_type`),
  KEY `idx_jewelry_gemstone` (`gemstone`),
  KEY `idx_jewelry_price` (`price`),
  CONSTRAINT `fk_jewelry_collection`
    FOREIGN KEY (`collection_id`) REFERENCES `collections` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Wishlist
-- ----------------------------------------------------------------------------
CREATE TABLE `wishlist` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `jewelry_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_wishlist_user_item` (`user_id`, `jewelry_id`),
  KEY `idx_wishlist_item` (`jewelry_id`),
  CONSTRAINT `fk_wishlist_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_wishlist_item`
    FOREIGN KEY (`jewelry_id`) REFERENCES `jewelry_items` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Cart Items
-- ----------------------------------------------------------------------------
CREATE TABLE `cart_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `session_id` VARCHAR(128) DEFAULT NULL,
  `jewelry_id` INT UNSIGNED NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `selected_size` VARCHAR(40) NOT NULL DEFAULT 'Standard',
  `gift_box` TINYINT(1) NOT NULL DEFAULT 1,
  `engraving_note` VARCHAR(80) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cart_user` (`user_id`),
  KEY `idx_cart_session` (`session_id`),
  KEY `idx_cart_jewelry` (`jewelry_id`),
  CONSTRAINT `fk_cart_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cart_jewelry`
    FOREIGN KEY (`jewelry_id`) REFERENCES `jewelry_items` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Orders
-- ----------------------------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `customer_name` VARCHAR(140) NOT NULL,
  `customer_email` VARCHAR(180) NOT NULL,
  `customer_phone` VARCHAR(40) NOT NULL,
  `shipping_address` VARCHAR(255) NOT NULL,
  `shipping_city` VARCHAR(100) NOT NULL,
  `shipping_postal` VARCHAR(30) NOT NULL,
  `shipping_country` VARCHAR(100) NOT NULL DEFAULT 'United States',
  `gift_message` TEXT DEFAULT NULL,
  `payment_method` ENUM('card', 'wire_transfer', 'private_client') NOT NULL DEFAULT 'card',
  `subtotal` DECIMAL(10,2) NOT NULL,
  `shipping_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `insurance_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('pending', 'crafting', 'insured_shipping', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`order_number`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Order Items
-- ----------------------------------------------------------------------------
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `jewelry_id` INT UNSIGNED DEFAULT NULL,
  `item_name` VARCHAR(160) NOT NULL,
  `item_sku` VARCHAR(50) NOT NULL,
  `metal_type` VARCHAR(80) NOT NULL,
  `selected_size` VARCHAR(40) NOT NULL DEFAULT 'Standard',
  `gift_box` TINYINT(1) NOT NULL DEFAULT 1,
  `engraving_note` VARCHAR(80) DEFAULT NULL,
  `quantity` INT NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `line_total` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_jewelry`
    FOREIGN KEY (`jewelry_id`) REFERENCES `jewelry_items` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Custom / Bespoke Inquiries
-- ----------------------------------------------------------------------------
CREATE TABLE `custom_inquiries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `full_name` VARCHAR(140) NOT NULL,
  `email` VARCHAR(180) NOT NULL,
  `phone` VARCHAR(40) DEFAULT NULL,
  `inquiry_type` ENUM('Bespoke Engagement Ring', 'Custom High Jewelry', 'Heirloom Redesign', 'Private Atelier Appointment') NOT NULL DEFAULT 'Bespoke Engagement Ring',
  `preferred_metal` VARCHAR(80) DEFAULT NULL,
  `preferred_gemstone` VARCHAR(80) DEFAULT NULL,
  `budget_range` VARCHAR(80) DEFAULT NULL,
  `preferred_date` DATE DEFAULT NULL,
  `notes` TEXT NOT NULL,
  `status` ENUM('new', 'reviewed', 'scheduled', 'completed') NOT NULL DEFAULT 'new',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inquiries_status` (`status`),
  CONSTRAINT `fk_inquiries_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- ============================================================================

-- Demo Accounts (Password for both accounts: "password")
INSERT INTO `users` (`full_name`, `email`, `password_hash`, `phone`, `address`, `city`, `postal_code`, `country`, `role`) VALUES
('Elena Moreau', 'atelier@aureliajewelry.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1 (212) 555-0190', '742 Fifth Avenue, Suite 1400', 'New York', '10019', 'United States', 'admin'),
('Claire Vance', 'claire.vance@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1 (212) 555-0148', '118 East 72nd Street, Apt 6B', 'New York', '10021', 'United States', 'customer');

-- Curated Collections
INSERT INTO `collections` (`name`, `slug`, `tagline`, `description`, `image_url`, `display_order`) VALUES
('Bridal & Engagement', 'bridal-engagement', 'Eternal Vows in GIA-Certified Brilliance', 'Architectural solitaires, pavé halos, and heirloom wedding bands crafted to celebrate a lifetime.', 'https://images.unsplash.com/photo-1605100804763-247f67b3557e?auto=format&fit=crop&w=1200&q=85', 1),
('Rings', 'rings', 'Sculptural Gold & Rare Colored Stones', 'Statement cocktail rings and refined stacking bands hand-finished in our Paris and New York ateliers.', 'https://images.unsplash.com/photo-1603561596112-0a132b757442?auto=format&fit=crop&w=1200&q=85', 2),
('Necklaces', 'necklaces', 'Luminous Pendants & Rivière Strands', 'Fluid chains, Akoya pearl drops, and diamond-set lockets designed to rest effortlessly along the collarbone.', 'https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?auto=format&fit=crop&w=1200&q=85', 3),
('Earrings', 'earrings', 'Light-Catching Silhouettes', 'From everyday diamond studs to articulated emerald chandeliers engineered for weightless movement.', 'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?auto=format&fit=crop&w=1200&q=85', 4),
('Bracelets', 'bracelets', 'Articulated Tennis Lines & Hinged Cuffs', 'Precision-linked bracelets and sculptural bangles that pair seamlessly from morning to gala.', 'https://images.unsplash.com/photo-1611591437281-460bfbe1220a?auto=format&fit=crop&w=1200&q=85', 5);

-- 12 Luxury Fine Jewelry Pieces
INSERT INTO `jewelry_items` (
  `collection_id`, `name`, `slug`, `sku`, `category`, `metal_type`, `karat`, `gemstone`,
  `carat_weight`, `weight_grams`, `price`, `stock`, `short_description`, `description`,
  `care_instructions`, `image_url`, `is_featured`, `is_bestseller`
) VALUES
(
  1, 'Solstice Oval Solitaire Ring', 'solstice-oval-solitaire-ring', 'AUR-BR-001', 'Bridal & Engagement',
  'Platinum', '950 PT', 'Diamond', '2.10 ct', 4.80, 12800.00, 4,
  'GIA-certified 2.10ct oval brilliant diamond suspended in a whisper-thin platinum cathedral gallery.',
  'Hand-forged in 950 platinum, the Solstice Oval Solitaire showcases an ethically sourced F-color, VVS1 oval brilliant diamond. A concealed micro-pavé halo rests beneath the crown, catching light from every angle while maintaining a classic, unadorned silhouette from above.',
  'Clean gently with warm water, mild pH-neutral soap, and a soft-bristle brush. Complimentary annual prong inspection and ultrasonic spa cleaning are included at any Aurélia boutique.',
  'https://images.unsplash.com/photo-1605100804763-247f67b3557e?auto=format&fit=crop&w=1000&q=85', 1, 1
),
(
  1, 'Étoile Pavé Eternity Band', 'etoile-pave-eternity-band', 'AUR-BR-002', 'Bridal & Engagement',
  '18K Rose Gold', '18K', 'Diamond', '1.45 ct', 3.10, 4250.00, 9,
  'Full-circle French-cut pavé diamonds set in warm 18K rose gold for effortless bridal stacking.',
  'Thirty-four matched round brilliant diamonds encircle the finger in an unbroken ribbon of light. Sculpted with a comfort-fit interior in 18K rose gold, the Étoile Eternity Band pairs harmoniously with solitaire engagement rings or stands alone as a refined milestone band.',
  'Avoid ultrasonic cleaners if stacked with softer gemstones. Store separately in its suede-lined Aurélia presentation box.',
  'https://images.unsplash.com/photo-1588444837495-c6cfeb53f32d?auto=format&fit=crop&w=1000&q=85', 1, 0
),
(
  2, 'Jardin Emerald Signet Ring', 'jardin-emerald-signet-ring', 'AUR-RG-003', 'Rings',
  '18K Yellow Gold', '18K', 'Emerald', '1.60 ct', 7.40, 6950.00, 5,
  'Colombian emerald step-cut centerpiece bezel-set in satin-brushed 18K yellow gold.',
  'Inspired by Parisian botanical ironwork, the Jardin Signet frames a vivid Muzo Colombian emerald in a softly tapered 18K yellow gold bezel. Hand-brushed satin shoulders contrast against mirror-polished inner edges for tactile warmth.',
  'Emeralds are naturally oiled; never use ultrasonic or steam cleaners. Wipe with a soft, slightly damp microfiber cloth after wear.',
  'https://images.unsplash.com/photo-1603561596112-0a132b757442?auto=format&fit=crop&w=1000&q=85', 1, 1
),
(
  2, 'Céleste Ceylon Sapphire Ring', 'celeste-ceylon-sapphire-ring', 'AUR-RG-004', 'Rings',
  'Platinum', '950 PT', 'Sapphire', '2.40 ct', 5.90, 9400.00, 3,
  'Velvety royal-blue Ceylon sapphire flanked by tapered baguette diamonds in 950 platinum.',
  'A quintessential three-stone composition honoring Art Deco symmetry. The unheated 2.40ct cushion-cut Sri Lankan sapphire is balanced by two custom-calibrated baguette diamonds set low to the hand in hand-engraved platinum.',
  'Clean with lukewarm water and mild soap. Avoid harsh household chemicals and extreme thermal shocks.',
  'https://images.unsplash.com/photo-1598560917807-1bae44bd2be8?auto=format&fit=crop&w=1000&q=85', 0, 1
),
(
  3, 'Lumière Diamond Rivière Necklace', 'lumiere-diamond-riviere-necklace', 'AUR-NK-005', 'Necklaces',
  'Platinum', '950 PT', 'Diamond', '6.80 ct', 18.60, 18500.00, 2,
  'Graduated round brilliant diamonds articulated in fluid 950 platinum links.',
  'Each of the eighty-two individually matched diamonds in the Lumière Rivière is hand-set into an ultra-low-profile articulated basket so the strand drapes like liquid light without flipping. Finished with a double-safety concealed box clasp.',
  'Lay flat in its bespoke velvet collar case. Bring to our atelier yearly for clasp tension and link inspection.',
  'https://images.unsplash.com/photo-1599643478518-a784e5dc4c8f?auto=format&fit=crop&w=1000&q=85', 1, 1
),
(
  3, 'Aurore South Sea Pearl Pendant', 'aurore-south-sea-pearl-pendant', 'AUR-NK-006', 'Necklaces',
  '18K Yellow Gold', '18K', 'Pearl', '12mm Pearl', 6.20, 2850.00, 11,
  'Lustrous 12mm Australian South Sea pearl suspended beneath a diamond-kissed gold bail.',
  'Selected for its satiny champagne overtone and flawless nacre, this natural South Sea pearl hangs gracefully from an adjustable 18K yellow gold cable chain accented with three marquise-cut diamonds.',
  'Pearls should be the last thing you put on and the first thing you take off. Wipe gently with a damp chamois cloth away from perfumes and hairspray.',
  'https://images.unsplash.com/photo-1611652022419-a9419f74343d?auto=format&fit=crop&w=1000&q=85', 1, 0
),
(
  3, 'Vespera Ruby Medallion Necklace', 'vespera-ruby-medallion-necklace', 'AUR-NK-007', 'Necklaces',
  '18K Rose Gold', '18K', 'Ruby', '0.95 ct', 8.30, 3900.00, 7,
  'Hand-fluted 18K rose gold talisman centered with a pigeon-blood Burmese ruby.',
  'Radial guilloché engraving catches warm candlelight across the face of the Vespera Medallion, drawing the eye to a star-set 0.95ct ruby at its heart. Suspended from a finely faceted 20-inch rose gold chain.',
  'Polish lightly with an untreated gold polishing cloth and store in an individual soft pouch.',
  'https://images.unsplash.com/photo-1515562141207-7a88fb7ce338?auto=format&fit=crop&w=1000&q=85', 0, 0
),
(
  4, 'Nocturne Emerald Drop Earrings', 'nocturne-emerald-drop-earrings', 'AUR-ER-008', 'Earrings',
  '18K Yellow Gold', '18K', 'Emerald', '2.80 ctw', 6.50, 7600.00, 4,
  'Articulated pear-shaped emeralds suspended from diamond-paved 18K gold linear bars.',
  'Designed for graceful movement, the Nocturne Drops pair vivid pear-cut emeralds with delicate knife-edge diamond bars that elongate the neckline. Equipped with custom comfort-lock posts for secure evening wear.',
  'Avoid immersion in ultrasonic baths. Wipe gently with a dry lint-free cloth after wearing.',
  'https://images.unsplash.com/photo-1535632066927-ab7c9ab60908?auto=format&fit=crop&w=1000&q=85', 1, 1
),
(
  4, 'Soleil Diamond Huggie Hoops', 'soleil-diamond-huggie-hoops', 'AUR-ER-009', 'Earrings',
  '18K Rose Gold', '18K', 'Diamond', '0.72 ctw', 4.10, 2150.00, 14,
  'Everyday inside-out diamond huggie hoops crafted in luminous 18K rose gold.',
  'Engineered with a seamless click-hinge closure, the Soleil Huggies feature micro-pavé diamonds along both the front arc and inner curve so brilliance remains uninterrupted from every angle.',
  'Clean occasionally with warm soapy water and a soft brush to restore diamond fire.',
  'https://images.unsplash.com/photo-1630019852942-f89202989a59?auto=format&fit=crop&w=1000&q=85', 0, 1
),
(
  4, 'Perle Baroque Atelier Drops', 'perle-baroque-atelier-drops', 'AUR-ER-010', 'Earrings',
  'Sterling Silver', '925 AG', 'Pearl', '14mm Pair', 9.20, 980.00, 16,
  'Organic freshwater baroque pearls paired with hand-hammered 925 sterling silver.',
  'Celebrating nature’s unrepeatable artistry, each pair of baroque pearls is hand-matched for iridescent sheen and suspended from sculptural rhodium-finished sterling silver hoops.',
  'Keep dry and away from cosmetics. Buff silver gently with an anti-tarnish cloth, avoiding direct abrasion on pearl surfaces.',
  'https://images.unsplash.com/photo-1596944924616-7b38e7cfac36?auto=format&fit=crop&w=1000&q=85', 0, 0
),
(
  5, 'Riviera Diamond Tennis Bracelet', 'riviera-diamond-tennis-bracelet', 'AUR-BC-011', 'Bracelets',
  '18K Yellow Gold', '18K', 'Diamond', '4.50 ctw', 11.80, 9850.00, 6,
  'Classic four-prong 4.50ctw diamond tennis line in rich 18K yellow gold.',
  'A timeless pillar of any fine jewelry wardrobe, the Riviera Tennis Bracelet unites fifty-six G-color VS1 diamonds in low-profile 18K yellow gold baskets for silky articulation around the wrist.',
  'Inspect the double figure-eight safety clasp before wear and clean gently with mild soap and lukewarm water.',
  'https://images.unsplash.com/photo-1611591437281-460bfbe1220a?auto=format&fit=crop&w=1000&q=85', 1, 1
),
(
  5, 'Sovereign Hinged Sculptural Cuff', 'sovereign-hinged-sculptural-cuff', 'AUR-BC-012', 'Bracelets',
  '18K Yellow Gold', '18K', 'Sapphire', '0.85 ct', 24.50, 5400.00, 5,
  'Architectural 18K gold oval cuff accented with flush-set blue sapphires.',
  'Hand-formed in solid 18K yellow gold with an ergonomic oval contour, the Sovereign Cuff features an invisible spring hinge and five flush-set Ceylon sapphires that glint subtly along the wrist.',
  'Store individually in its suede pouch to preserve the mirror-polished gold finish.',
  'https://images.unsplash.com/photo-1573408301185-9146fe634ad0?auto=format&fit=crop&w=1000&q=85', 1, 0
),
(
  2, 'Imperial Ruby Pavé Cocktail Ring', 'imperial-ruby-pave-cocktail-ring', 'AUR-RG-013', 'Rings',
  '18K Rose Gold', '18K', 'Ruby', '1.90 ct', 6.10, 8200.00, 3,
  'Oval-cut Mozambique ruby encircled by a delicate halo of brilliant-cut diamonds.',
  'Rich crimson meets luminous warmth in the Imperial Cocktail Ring. An unheated 1.90ct ruby sits elevated in an airy 18K rose gold gallery lined with 0.60ct of micro-pavé diamonds.',
  'Clean gently with warm water and mild dish soap. Complimentary annual prong check included.',
  'https://images.unsplash.com/photo-1602751584552-8ba73aad10e1?auto=format&fit=crop&w=1000&q=85', 0, 0
),
(
  5, 'atelier Silver Link Chain Bracelet', 'atelier-silver-link-chain-bracelet', 'AUR-BC-014', 'Bracelets',
  'Sterling Silver', '925 AG', 'Diamond', '0.25 ctw', 16.40, 1250.00, 12,
  'Hand-soldered heavy 925 sterling silver oval links with a single pavé diamond toggle.',
  'Modern understated luxury in substantial hallmarked 925 sterling silver. A diamond-encrusted central link elevates this everyday heirloom bracelet with a whisper of brilliance.',
  'Buff periodically with a silver polishing cloth and store in an airtight anti-tarnish pouch.',
  'https://images.unsplash.com/photo-1617038220319-276d3cfab638?auto=format&fit=crop&w=1000&q=85', 0, 0
);

-- Seed Wishlist for Demo Client
INSERT INTO `wishlist` (`user_id`, `jewelry_id`) VALUES
(2, 1),
(2, 5),
(2, 8);

-- Seed Sample Order for Demo Client
INSERT INTO `orders` (
  `order_number`, `user_id`, `customer_name`, `customer_email`, `customer_phone`,
  `shipping_address`, `shipping_city`, `shipping_postal`, `shipping_country`,
  `gift_message`, `payment_method`, `subtotal`, `shipping_cost`, `insurance_fee`, `total_amount`, `status`
) VALUES (
  'AUR-2026-1048', 2, 'Claire Vance', 'claire.vance@example.com', '+1 (212) 555-0148',
  '118 East 72nd Street, Apt 6B', 'New York', '10021', 'United States',
  'For our tenth anniversary — forever yours.', 'card', 9850.00, 0.00, 0.00, 9850.00, 'crafting'
);

INSERT INTO `order_items` (
  `order_id`, `jewelry_id`, `item_name`, `item_sku`, `metal_type`,
  `selected_size`, `gift_box`, `engraving_note`, `quantity`, `unit_price`, `line_total`
) VALUES (
  1, 11, 'Riviera Diamond Tennis Bracelet', 'AUR-BC-011', '18K Yellow Gold',
  '6.5 in (Standard)', 1, 'C & M · X', 1, 9850.00, 9850.00
);

-- Seed Sample Bespoke Consultation Inquiries
INSERT INTO `custom_inquiries` (
  `user_id`, `full_name`, `email`, `phone`, `inquiry_type`,
  `preferred_metal`, `preferred_gemstone`, `budget_range`, `preferred_date`, `notes`, `status`
) VALUES
(
  2, 'Claire Vance', 'claire.vance@example.com', '+1 (212) 555-0148', 'Heirloom Redesign',
  '18K Yellow Gold', 'Emerald', '$10,000 – $25,000', '2026-12-20',
  'I would love to reset my grandmother''s 2.2ct emerald-cut emerald into a low-profile east-west signet ring with subtle baguette shoulders.', 'scheduled'
),
(
  NULL, 'Julian Sterling', 'j.sterling@example.com', '+1 (310) 555-0192', 'Bespoke Engagement Ring',
  'Platinum', 'Diamond', '$25,000+', '2026-12-28',
  'Seeking a 3ct GIA-certified radiant-cut diamond with hidden sapphire pavé details for a January proposal in Paris.', 'new'
);
