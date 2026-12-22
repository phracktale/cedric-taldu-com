-- Socle de contenu A-Press (cedric-taldu, spec 13, lot A1) : réglages,
-- médiathèque, redirections des anciennes adresses.
--
-- Portée « core-socle ». Un site neuf joue ce fichier ; un site qui possède déjà
-- ces tables (cedrictaldu) les ADOPTE : voir Migrator::adopt(). Le schéma est
-- celui de cedrictaldu après sa migration 0038.

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(100) NOT NULL,
  value JSON NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- checksum : SHA-256 du fichier rangé, deux envois de la même image ne créent
-- qu'une entrée. focal_x, focal_y : point d'intérêt du recadrage, de 0 à 100.
CREATE TABLE IF NOT EXISTS media (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  storage_path VARCHAR(255) NOT NULL,
  source_storage_path VARCHAR(255) DEFAULT NULL,
  public_basename VARCHAR(120) NOT NULL,
  mime VARCHAR(60) NOT NULL,
  width SMALLINT UNSIGNED NOT NULL,
  height SMALLINT UNSIGNED NOT NULL,
  bytes INT UNSIGNED NOT NULL,
  checksum CHAR(64) NOT NULL,
  original_name VARCHAR(255) DEFAULT NULL,
  copyright VARCHAR(190) DEFAULT NULL,
  focal_x TINYINT UNSIGNED DEFAULT NULL,
  focal_y TINYINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_media_checksum (checksum),
  UNIQUE KEY uq_media_basename (public_basename)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS media_translations (
  media_id INT UNSIGNED NOT NULL,
  locale CHAR(2) NOT NULL,
  alt VARCHAR(255) NOT NULL DEFAULT '',
  caption VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (media_id, locale),
  CONSTRAINT fk_mt_media FOREIGN KEY (media_id) REFERENCES media (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- from_path, to_path : chemins sans préfixe de site ni langue.
CREATE TABLE IF NOT EXISTS redirects (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  locale CHAR(2) NOT NULL,
  from_path VARCHAR(255) NOT NULL,
  to_path VARCHAR(255) NOT NULL,
  hits INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_redirect_from (locale, from_path)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
