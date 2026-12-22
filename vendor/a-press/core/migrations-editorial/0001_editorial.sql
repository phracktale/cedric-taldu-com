-- Site éditorial A-Press (cedric-taldu, spec 13, lot A2) : pages et actus,
-- blocs de bibliothèque, historique des versions, messages de contact.
--
-- Portée « core-editorial », après « core-admin » et « core-socle » dont ces
-- tables dépendent. Un site neuf joue ce fichier ; un site qui possède déjà ces
-- tables (cedrictaldu) les ADOPTE. Le schéma est celui de cedrictaldu après sa
-- migration 0039.

-- code : pages dont la route est fixe (accueil, actus, contact, mentions…).
-- legacy_post_id : actu d'origine d'un site qui a migré ses actus en pages.
CREATE TABLE IF NOT EXISTS pages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(60) DEFAULT NULL,
  page_type VARCHAR(20) NOT NULL DEFAULT 'page',
  template_id INT UNSIGNED DEFAULT NULL,
  parent_id INT UNSIGNED DEFAULT NULL,
  position INT UNSIGNED NOT NULL DEFAULT 0,
  cover_media_id INT UNSIGNED DEFAULT NULL,
  attachment_path VARCHAR(255) DEFAULT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  event_date DATE DEFAULT NULL,
  event_end_date DATE DEFAULT NULL,
  event_place VARCHAR(200) DEFAULT NULL,
  event_street VARCHAR(200) DEFAULT NULL,
  event_postal_code VARCHAR(16) DEFAULT NULL,
  event_city VARCHAR(120) DEFAULT NULL,
  event_country CHAR(2) NOT NULL DEFAULT 'FR',
  event_url VARCHAR(500) DEFAULT NULL,
  event_status VARCHAR(20) NOT NULL DEFAULT 'scheduled',
  event_organizer VARCHAR(200) DEFAULT NULL,
  event_organizer_url VARCHAR(500) DEFAULT NULL,
  event_price_cents INT UNSIGNED DEFAULT NULL,
  legacy_post_id INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY code (code),
  UNIQUE KEY uq_page_legacy_post (legacy_post_id),
  KEY fk_page_media (cover_media_id),
  KEY idx_page_publication (parent_id, is_published, published_at),
  CONSTRAINT fk_page_media FOREIGN KEY (cover_media_id) REFERENCES media (id) ON DELETE SET NULL,
  CONSTRAINT fk_page_parent FOREIGN KEY (parent_id) REFERENCES pages (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS page_translations (
  page_id INT UNSIGNED NOT NULL,
  locale CHAR(2) NOT NULL,
  slug VARCHAR(190) NOT NULL,
  title VARCHAR(220) NOT NULL,
  excerpt VARCHAR(400) DEFAULT NULL,
  body LONGTEXT,
  event_description TEXT,
  blocks JSON DEFAULT NULL,
  meta_title VARCHAR(180) DEFAULT NULL,
  meta_description VARCHAR(300) DEFAULT NULL,
  PRIMARY KEY (page_id, locale),
  UNIQUE KEY uq_page_slug (locale, slug),
  CONSTRAINT fk_pgt_page FOREIGN KEY (page_id) REFERENCES pages (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_blocks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  illustration_media_id INT UNSIGNED DEFAULT NULL,
  blocks_fr JSON DEFAULT NULL,
  blocks_en JSON DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY fk_content_block_illustration (illustration_media_id),
  CONSTRAINT fk_content_block_illustration FOREIGN KEY (illustration_media_id) REFERENCES media (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Versions de tout ce qui s'édite : page, réglage, bloc, template.
CREATE TABLE IF NOT EXISTS revisions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  subject_type VARCHAR(30) NOT NULL,
  subject_key VARCHAR(190) NOT NULL,
  label VARCHAR(200) NOT NULL,
  action VARCHAR(20) NOT NULL,
  snapshot LONGTEXT NOT NULL,
  user_id INT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_revision_subject (subject_type, subject_key, id),
  KEY idx_revision_created (created_at),
  KEY fk_revision_user (user_id),
  CONSTRAINT fk_revision_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- context_ref : élément du site dont parle le message (« artwork:12 »), résolu
-- par l'extension qui le propose. ip_hash : SHA-256(ip + poivre).
CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  context_ref VARCHAR(80) DEFAULT NULL,
  sender_name VARCHAR(160) NOT NULL,
  sender_email VARCHAR(190) NOT NULL,
  subject VARCHAR(220) NOT NULL,
  body TEXT NOT NULL,
  locale CHAR(2) NOT NULL DEFAULT 'fr',
  status ENUM('new','read','answered','spam') NOT NULL DEFAULT 'new',
  ip_hash CHAR(64) DEFAULT NULL,
  user_agent VARCHAR(255) DEFAULT NULL,
  privacy_consented_at DATETIME DEFAULT NULL,
  spam_score TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_msg_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Premières pages d'un site neuf. Un site qui adopte ces tables n'exécute pas ce
-- fichier : les siennes ne bougent pas. À propos et Mentions légales attendent
-- leur texte, donc non publiées ; Confidentialité est liée au formulaire de contact.
INSERT INTO pages (code, page_type, position, is_published, created_at, updated_at) VALUES
  ('home', 'page', 0, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  ('about', 'page', 1, 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  ('news', 'rubrique', 100, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  ('contact', 'contact', 101, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  ('legal', 'page', 102, 0, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  ('privacy', 'page', 103, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP());

INSERT INTO page_translations (page_id, locale, slug, title, body)
SELECT p.id, t.locale, t.slug, t.title, t.body
FROM pages p
INNER JOIN (
  SELECT 'home' AS code, 'fr' AS locale, 'page-home' AS slug, 'Accueil' AS title, NULL AS body
  UNION ALL SELECT 'home', 'en', 'page-home', 'Home', NULL
  UNION ALL SELECT 'about', 'fr', 'a-propos', 'À propos', NULL
  UNION ALL SELECT 'about', 'en', 'about', 'About', NULL
  UNION ALL SELECT 'news', 'fr', 'page-news', 'Actus', NULL
  UNION ALL SELECT 'news', 'en', 'page-news', 'News', NULL
  UNION ALL SELECT 'contact', 'fr', 'page-contact', 'Contact', NULL
  UNION ALL SELECT 'contact', 'en', 'page-contact', 'Contact', NULL
  UNION ALL SELECT 'legal', 'fr', 'mentions-legales', 'Mentions légales', NULL
  UNION ALL SELECT 'legal', 'en', 'legal-notice', 'Legal notice', NULL
  UNION ALL SELECT 'privacy', 'fr', 'confidentialite', 'Confidentialité',
    '<p>Les informations envoyées par le formulaire de contact servent uniquement à répondre à votre demande.</p>'
  UNION ALL SELECT 'privacy', 'en', 'privacy', 'Privacy',
    '<p>Information sent through the contact form is only used to answer your request.</p>'
) t ON t.code COLLATE utf8mb4_unicode_ci = p.code;
