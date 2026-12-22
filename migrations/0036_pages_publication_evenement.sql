-- Accueil, contact et actus deviennent des pages (spec 12, lot T5) : ce qu'une
-- actu portait en propre passe sur les pages. Le schéma seul ; les données
-- suivent en 0037.
--
-- `published_at` vide : visible dès que la page est publiée. Dans le futur : la
-- page attend sa date. `legacy_post_id` garde le numéro de l'ancienne actu, pour
-- que ses anciennes adresses d'administration mènent encore à la bonne page.
ALTER TABLE pages
  ADD COLUMN published_at DATETIME NULL AFTER is_published,
  ADD COLUMN event_date DATE NULL,
  ADD COLUMN event_end_date DATE NULL,
  ADD COLUMN event_place VARCHAR(200) NULL,
  ADD COLUMN event_street VARCHAR(200) NULL,
  ADD COLUMN event_postal_code VARCHAR(16) NULL,
  ADD COLUMN event_city VARCHAR(120) NULL,
  ADD COLUMN event_country CHAR(2) NOT NULL DEFAULT 'FR',
  ADD COLUMN event_url VARCHAR(500) NULL,
  ADD COLUMN event_status VARCHAR(20) NOT NULL DEFAULT 'scheduled',
  ADD COLUMN event_organizer VARCHAR(200) NULL,
  ADD COLUMN event_organizer_url VARCHAR(500) NULL,
  ADD COLUMN event_price_cents INT UNSIGNED NULL,
  ADD COLUMN legacy_post_id INT UNSIGNED NULL,
  ADD UNIQUE KEY uq_page_legacy_post (legacy_post_id),
  ADD INDEX idx_page_publication (parent_id, is_published, published_at);

ALTER TABLE page_translations
  ADD COLUMN excerpt VARCHAR(400) NULL AFTER title,
  ADD COLUMN event_description TEXT NULL AFTER body;
