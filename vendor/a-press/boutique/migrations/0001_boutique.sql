-- Boutique : catalogue vendu, paniers, commandes, TVA, livraison, espace client.
--
-- Schéma repris à l'identique des tables d'un site qui l'avait déjà : elles y sont
-- adoptées sans rien exécuter (Migrator::adopt). S'appuie sur la table artworks de
-- l'extension Galerie. Les colonnes d'impression à la demande restent vides sans
-- imprimeur. Une migration fusionnée n'est JAMAIS modifiée : on en ajoute une.

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  artwork_id INT UNSIGNED NOT NULL,
  kind enum('limited','standard') NOT NULL,
  processing_mode enum('artist_manual','prodigi_auto') NOT NULL DEFAULT 'prodigi_auto',
  edition_size SMALLINT UNSIGNED DEFAULT NULL,
  editions_sold SMALLINT UNSIGNED NOT NULL DEFAULT '0',
  is_signed tinyint(1) NOT NULL DEFAULT '0',
  has_rehaut tinyint(1) NOT NULL DEFAULT '0',
  vat_category enum('original_artwork','original_print','standard_goods') NOT NULL DEFAULT 'standard_goods',
  is_published tinyint(1) NOT NULL DEFAULT '0',
  position SMALLINT UNSIGNED NOT NULL DEFAULT '0',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY (id),
  KEY idx_prod_artwork (artwork_id,is_published,position),
  CONSTRAINT fk_prod_art FOREIGN KEY (artwork_id) REFERENCES artworks (id) ON DELETE CASCADE,
  CONSTRAINT ck_edition CHECK (((kind <> 'limited') or (edition_size is not null))),
  CONSTRAINT ck_editions_sold CHECK (((edition_size is null) or (editions_sold <= edition_size)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_translations (
  product_id INT UNSIGNED NOT NULL,
  locale char(2) NOT NULL,
  title varchar(200) NOT NULL,
  description text,
  PRIMARY KEY (product_id,locale),
  CONSTRAINT fk_pt_prod FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_variants (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  sku varchar(60) NOT NULL,
  prodigi_sku varchar(60) DEFAULT NULL,
  prodigi_sizing varchar(20) NOT NULL DEFAULT 'fillPrintArea',
  size_label varchar(60) NOT NULL,
  width_mm SMALLINT UNSIGNED DEFAULT NULL,
  height_mm SMALLINT UNSIGNED DEFAULT NULL,
  is_framed tinyint(1) NOT NULL DEFAULT '0',
  price_cents INT UNSIGNED NOT NULL,
  stock_qty SMALLINT UNSIGNED NOT NULL DEFAULT '0',
  weight_grams SMALLINT UNSIGNED NOT NULL,
  is_active tinyint(1) NOT NULL DEFAULT '1',
  position SMALLINT UNSIGNED NOT NULL DEFAULT '0',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY sku (sku),
  UNIQUE KEY uq_variant (product_id,size_label,is_framed),
  KEY idx_var_product (product_id,is_active,position),
  CONSTRAINT fk_var_prod FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS carts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  token char(64) NOT NULL,
  locale char(2) NOT NULL DEFAULT 'fr',
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY token (token),
  KEY idx_carts_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cart_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cart_id INT UNSIGNED NOT NULL,
  kind enum('original','reproduction') NOT NULL,
  artwork_id INT UNSIGNED DEFAULT NULL,
  variant_id INT UNSIGNED DEFAULT NULL,
  qty SMALLINT UNSIGNED NOT NULL DEFAULT '1',
  created_at datetime NOT NULL,
  target_id INT UNSIGNED GENERATED ALWAYS AS (coalesce(artwork_id,variant_id)) VIRTUAL NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cart_line (cart_id,kind,target_id),
  KEY fk_ci_art (artwork_id),
  KEY fk_ci_var (variant_id),
  CONSTRAINT fk_ci_art FOREIGN KEY (artwork_id) REFERENCES artworks (id) ON DELETE CASCADE,
  CONSTRAINT fk_ci_cart FOREIGN KEY (cart_id) REFERENCES carts (id) ON DELETE CASCADE,
  CONSTRAINT fk_ci_var FOREIGN KEY (variant_id) REFERENCES product_variants (id) ON DELETE CASCADE,
  CONSTRAINT ck_ci_target CHECK ((((kind = 'original') and (artwork_id is not null) and (variant_id is null)) or ((kind = 'reproduction') and (variant_id is not null) and (artwork_id is null))))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference varchar(20) NOT NULL,
  status enum('pending','paid','failed','cancelled','shipped','refunded') NOT NULL DEFAULT 'pending',
  locale char(2) NOT NULL DEFAULT 'fr',
  currency char(3) NOT NULL DEFAULT 'EUR',
  customer_email varchar(190) NOT NULL,
  customer_name varchar(160) NOT NULL,
  customer_phone varchar(40) DEFAULT NULL,
  shipping_method enum('pickup','shipping','appointment') NOT NULL DEFAULT 'shipping',
  shipping_address json DEFAULT NULL,
  billing_address json DEFAULT NULL,
  subtotal_cents INT UNSIGNED NOT NULL,
  shipping_cents INT UNSIGNED NOT NULL DEFAULT '0',
  vat_cents INT UNSIGNED NOT NULL DEFAULT '0',
  total_cents INT UNSIGNED NOT NULL,
  vat_mode enum('exempt_293b','taxed') NOT NULL DEFAULT 'exempt_293b',
  stripe_session_id varchar(255) DEFAULT NULL,
  stripe_payment_intent_id varchar(255) DEFAULT NULL,
  prodigi_order_id varchar(80) DEFAULT NULL,
  prodigi_status varchar(40) DEFAULT NULL,
  prodigi_submitted_at datetime DEFAULT NULL,
  access_token char(64) NOT NULL,
  customer_note text,
  anomaly_note text,
  tracking_carrier varchar(60) DEFAULT NULL,
  tracking_number varchar(80) DEFAULT NULL,
  tracking_url varchar(500) DEFAULT NULL,
  paid_at datetime DEFAULT NULL,
  shipped_at datetime DEFAULT NULL,
  cancelled_at datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  updated_at datetime NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY reference (reference),
  UNIQUE KEY stripe_session_id (stripe_session_id),
  KEY idx_orders_status (status),
  KEY idx_orders_created (created_at),
  KEY idx_orders_anomaly (anomaly_note(1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  kind enum('original','reproduction') NOT NULL,
  artwork_id INT UNSIGNED DEFAULT NULL,
  variant_id INT UNSIGNED DEFAULT NULL,
  label varchar(255) NOT NULL,
  sku varchar(60) DEFAULT NULL,
  qty SMALLINT UNSIGNED NOT NULL,
  unit_price_cents INT UNSIGNED NOT NULL,
  total_cents INT UNSIGNED NOT NULL,
  vat_category enum('original_artwork','original_print','standard_goods') NOT NULL,
  no_withdrawal tinyint(1) NOT NULL DEFAULT '0',
  vat_rate_bps SMALLINT UNSIGNED NOT NULL,
  ht_cents INT UNSIGNED NOT NULL,
  vat_cents INT UNSIGNED NOT NULL,
  shipping_share_cents INT UNSIGNED NOT NULL DEFAULT '0',
  shipping_ht_cents INT UNSIGNED NOT NULL DEFAULT '0',
  shipping_vat_cents INT UNSIGNED NOT NULL DEFAULT '0',
  edition_number SMALLINT UNSIGNED DEFAULT NULL,
  anomaly varchar(40) DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_oi_order (order_id),
  KEY fk_oi_art (artwork_id),
  KEY fk_oi_var (variant_id),
  CONSTRAINT fk_oi_art FOREIGN KEY (artwork_id) REFERENCES artworks (id) ON DELETE SET NULL,
  CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_var FOREIGN KEY (variant_id) REFERENCES product_variants (id) ON DELETE SET NULL,
  CONSTRAINT ck_oi_line_total CHECK ((total_cents = (ht_cents + vat_cents))),
  CONSTRAINT ck_oi_shipping_share CHECK ((shipping_share_cents = (shipping_ht_cents + shipping_vat_cents)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stripe_events (
  event_id varchar(80) NOT NULL,
  type varchar(80) NOT NULL,
  payload_hash char(64) NOT NULL,
  processed_at datetime DEFAULT NULL,
  received_at datetime NOT NULL,
  PRIMARY KEY (event_id),
  KEY idx_events_processed (processed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vat_rates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category enum('original_artwork','original_print','standard_goods') NOT NULL,
  rate_bps SMALLINT UNSIGNED NOT NULL,
  valid_from date NOT NULL,
  valid_to date DEFAULT NULL,
  legal_reference varchar(160) DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_vat_period (category,valid_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shipping_zones (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code varchar(20) NOT NULL,
  label_fr varchar(80) NOT NULL,
  label_en varchar(80) NOT NULL,
  countries json NOT NULL,
  position SMALLINT UNSIGNED NOT NULL DEFAULT '0',
  PRIMARY KEY (id),
  UNIQUE KEY code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shipping_rates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  zone_id INT UNSIGNED NOT NULL,
  max_weight_grams INT UNSIGNED NOT NULL,
  price_cents INT UNSIGNED NOT NULL,
  free_above_cents INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rate (zone_id,max_weight_grams),
  CONSTRAINT fk_rate_zone FOREIGN KEY (zone_id) REFERENCES shipping_zones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_login_tokens (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email varchar(190) NOT NULL,
  token_hash char(64) NOT NULL,
  expires_at datetime NOT NULL,
  used_at datetime DEFAULT NULL,
  created_at datetime NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_customer_token (token_hash),
  KEY idx_customer_token_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Taux de TVA français, grille de port à ajuster, franchise en base par défaut.
INSERT IGNORE INTO vat_rates (category, rate_bps, valid_from, valid_to, legal_reference, created_at) VALUES
  ('original_artwork', 1000, '2014-01-01', '2024-12-31', 'CGI art. 278 septies (abrogé)', NOW()),
  ('original_artwork',  550, '2025-01-01', NULL, 'CGI art. 278-0 bis I (LF 2024, art. 83)', NOW()),
  ('original_print',    550, '2025-01-01', NULL, 'CGI art. 278-0 bis I / art. 98 A ann. III', NOW()),
  ('standard_goods',   2000, '2014-01-01', NULL, 'CGI art. 278 — taux normal', NOW());
INSERT IGNORE INTO shipping_zones (code, label_fr, label_en, countries, position) VALUES
  ('FR', 'France', 'France', '["FR"]', 10),
  ('EU', 'Union européenne', 'European Union',
   '["AT","BE","BG","HR","CY","CZ","DK","EE","FI","DE","GR","HU","IE","IT","LV","LT","LU","MT","NL","PL","PT","RO","SK","SI","ES","SE"]', 20),
  ('WORLD', 'Reste du monde', 'Rest of the world', '["*"]', 30);
INSERT IGNORE INTO shipping_rates (zone_id, max_weight_grams, price_cents, free_above_cents)
SELECT id, 10000, 900, 30000 FROM shipping_zones WHERE code = 'FR';
INSERT IGNORE INTO shipping_rates (zone_id, max_weight_grams, price_cents, free_above_cents)
SELECT id, 10000, 2000, 80000 FROM shipping_zones WHERE code = 'EU';
INSERT IGNORE INTO shipping_rates (zone_id, max_weight_grams, price_cents, free_above_cents)
SELECT id, 10000, 3500, NULL FROM shipping_zones WHERE code = 'WORLD';
INSERT IGNORE INTO settings (`key`, value, updated_at) VALUES
  ('vat', '{"mode":"exempt_293b","taxable_from":null}', NOW()),
  ('shipping', '{"packaging_grams":250}', NOW());
