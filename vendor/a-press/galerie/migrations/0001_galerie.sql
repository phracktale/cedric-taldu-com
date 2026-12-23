-- Extension Galerie (cedric-taldu, spec 13, lot A3) : galeries, séries, œuvres.
--
-- Demande la table media (jeu « core-socle »). Un site neuf joue ce fichier à
-- l'activation ; un site qui possède déjà ces tables (cedrictaldu) les ADOPTE.
-- Le schéma est celui de cedrictaldu après sa migration 0039.

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cover_media_id INT UNSIGNED DEFAULT NULL,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_cat_publication (is_published, position),
  KEY fk_cat_media (cover_media_id),
  CONSTRAINT fk_cat_media FOREIGN KEY (cover_media_id) REFERENCES media (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS category_translations (
  category_id INT UNSIGNED NOT NULL,
  locale CHAR(2) NOT NULL,
  slug VARCHAR(160) NOT NULL,
  eyebrow VARCHAR(160) DEFAULT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  method_text TEXT,
  meta_title VARCHAR(180) DEFAULT NULL,
  meta_description VARCHAR(300) DEFAULT NULL,
  PRIMARY KEY (category_id, locale),
  UNIQUE KEY uq_cat_slug (locale, slug),
  CONSTRAINT fk_ct_cat FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS series (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NOT NULL,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_series_cat (category_id, is_published, position),
  CONSTRAINT fk_series_cat FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS series_translations (
  series_id INT UNSIGNED NOT NULL,
  locale CHAR(2) NOT NULL,
  slug VARCHAR(160) NOT NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT,
  PRIMARY KEY (series_id, locale),
  UNIQUE KEY uq_series_slug (locale, slug),
  CONSTRAINT fk_st_series FOREIGN KEY (series_id) REFERENCES series (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- reserved_until, vat_category, weight_grams, is_oversized, shipping_on_quote,
-- prints_no_withdrawal, print_asset_* : décrivent l'œuvre pour l'extension qui la
-- vend. Sans elle, la galerie les garde sans les montrer.
CREATE TABLE IF NOT EXISTS artworks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NOT NULL,
  series_id INT UNSIGNED DEFAULT NULL,
  reference VARCHAR(40) NOT NULL,
  year SMALLINT UNSIGNED DEFAULT NULL,
  technique VARCHAR(160) DEFAULT NULL,
  width_mm SMALLINT UNSIGNED DEFAULT NULL,
  height_mm SMALLINT UNSIGNED DEFAULT NULL,
  depth_mm INT UNSIGNED DEFAULT NULL,
  is_signed TINYINT(1) NOT NULL DEFAULT 1,
  price_cents INT UNSIGNED DEFAULT NULL,
  vat_category ENUM('original_artwork','original_print','standard_goods') NOT NULL DEFAULT 'original_artwork',
  status ENUM('draft','available','reserved','sold','not_for_sale') NOT NULL DEFAULT 'draft',
  stock_mode ENUM('original','quantity','unlimited') NOT NULL DEFAULT 'original',
  stock_qty INT UNSIGNED DEFAULT NULL,
  reserved_until DATETIME DEFAULT NULL,
  weight_grams SMALLINT UNSIGNED DEFAULT NULL,
  is_oversized TINYINT(1) NOT NULL DEFAULT 0,
  shipping_on_quote TINYINT(1) NOT NULL DEFAULT 0,
  prints_no_withdrawal TINYINT(1) NOT NULL DEFAULT 0,
  primary_media_id INT UNSIGNED DEFAULT NULL,
  print_asset_path VARCHAR(255) DEFAULT NULL,
  print_asset_mime VARCHAR(100) DEFAULT NULL,
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  works_position INT UNSIGNED NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY reference (reference),
  KEY idx_art_cat (category_id, is_published, position),
  KEY idx_art_series (series_id, is_published, position),
  KEY idx_art_status (status),
  KEY fk_art_media (primary_media_id),
  KEY idx_art_works (is_published, works_position),
  CONSTRAINT fk_art_cat FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT,
  CONSTRAINT fk_art_media FOREIGN KEY (primary_media_id) REFERENCES media (id) ON DELETE SET NULL,
  CONSTRAINT fk_art_series FOREIGN KEY (series_id) REFERENCES series (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS artwork_translations (
  artwork_id INT UNSIGNED NOT NULL,
  locale CHAR(2) NOT NULL,
  slug VARCHAR(190) NOT NULL,
  eyebrow VARCHAR(160) DEFAULT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  detail TEXT,
  meta_title VARCHAR(180) DEFAULT NULL,
  meta_description VARCHAR(300) DEFAULT NULL,
  PRIMARY KEY (artwork_id, locale),
  UNIQUE KEY uq_art_slug (locale, slug),
  CONSTRAINT fk_at_art FOREIGN KEY (artwork_id) REFERENCES artworks (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS artwork_media (
  artwork_id INT UNSIGNED NOT NULL,
  media_id INT UNSIGNED NOT NULL,
  role ENUM('main','detail','context') NOT NULL DEFAULT 'detail',
  position SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (artwork_id, media_id),
  KEY idx_am_ordre (artwork_id, role, position),
  KEY fk_am_media (media_id),
  CONSTRAINT fk_am_art FOREIGN KEY (artwork_id) REFERENCES artworks (id) ON DELETE CASCADE,
  CONSTRAINT fk_am_media FOREIGN KEY (media_id) REFERENCES media (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
