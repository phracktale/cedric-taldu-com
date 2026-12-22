-- Templates de page (lot T2) : un titre, un type de page et une composition par
-- langue. `code` désigne une template livrée avec A-Press, qui ne s'archive ni
-- ne se supprime. `archived_at` retire du choix et met en lecture seule.

CREATE TABLE IF NOT EXISTS core_templates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(40) DEFAULT NULL,
  title VARCHAR(120) NOT NULL,
  kind VARCHAR(20) NOT NULL,
  archived_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_template_code (code),
  KEY idx_template_archived (archived_at, title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS core_template_compositions (
  template_id INT UNSIGNED NOT NULL,
  locale VARCHAR(8) NOT NULL,
  nodes LONGTEXT NOT NULL,
  PRIMARY KEY (template_id, locale),
  CONSTRAINT fk_template_composition FOREIGN KEY (template_id) REFERENCES core_templates (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO core_templates (code, title, kind, created_at, updated_at) VALUES
  ('page', 'Page générique', 'page', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  ('rubrique', 'Rubrique générique', 'rubrique', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  ('actus', 'Actus', 'rubrique', UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  ('contact', 'Contact', 'contact', UTC_TIMESTAMP(), UTC_TIMESTAMP());

INSERT IGNORE INTO core_template_compositions (template_id, locale, nodes)
SELECT id, 'fr', CASE code
    WHEN 'page' THEN '["header","cover","body"]'
    WHEN 'rubrique' THEN '["header","cover","body","children"]'
    WHEN 'actus' THEN '["header","children"]'
    ELSE '["header","body","form"]'
  END
FROM core_templates WHERE code IN ('page', 'rubrique', 'actus', 'contact');
