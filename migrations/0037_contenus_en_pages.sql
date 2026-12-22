-- Reprise des contenus (spec 12, lot T5) : accueil, contact et actus deviennent
-- des pages, chaque actu une page rangée sous Actus. Aucune adresse publique ne
-- change. Rien n'est effacé : `posts`, `post_translations`, `home.layout` et
-- `contact.page` restent en base, plus lus (sauf les coordonnées de contact).

-- Trois pages à code fixe. Leur slug ne sert pas d'adresse : leur route la donne.
INSERT INTO pages (code, page_type, position, is_published, created_at, updated_at) VALUES
  ('home', 'page', 0, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  ('news', 'rubrique', 100, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP()),
  ('contact', 'contact', 101, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP());

INSERT INTO page_translations (page_id, locale, slug, title)
SELECT p.id, l.locale, CONCAT('page-', p.code), CASE p.code
    WHEN 'home' THEN IF(l.locale = 'fr', 'Accueil', 'Home')
    WHEN 'news' THEN IF(l.locale = 'fr', 'Actus', 'News')
    ELSE 'Contact'
  END
FROM pages p
CROSS JOIN (SELECT 'fr' AS locale UNION ALL SELECT 'en') l
WHERE p.code IN ('home', 'news', 'contact');

-- Titre et introduction de Contenus › Contact ; l'anglais vide reprenait le
-- français. L'introduction était du texte simple : elle est échappée.
UPDATE page_translations t
INNER JOIN pages p ON p.id = t.page_id AND p.code = 'contact'
INNER JOIN settings s ON s.`key` = 'contact.page'
SET
  t.title = COALESCE(
    NULLIF(JSON_UNQUOTE(JSON_EXTRACT(s.value, CONCAT('$.', t.locale, '.title'))), ''),
    NULLIF(JSON_UNQUOTE(JSON_EXTRACT(s.value, '$.fr.title')), ''),
    'Contact'
  ),
  t.body = CONCAT('<p>', REPLACE(REPLACE(REPLACE(COALESCE(
    NULLIF(JSON_UNQUOTE(JSON_EXTRACT(s.value, CONCAT('$.', t.locale, '.intro'))), ''),
    NULLIF(JSON_UNQUOTE(JSON_EXTRACT(s.value, '$.fr.intro')), '')
  ), '&', '&amp;'), '<', '&lt;'), '>', '&gt;'), '</p>');

-- L'ordre des sections de l'accueil devient la composition de la page. Sans ce
-- réglage, la composition reste vide : l'ordre d'origine s'applique.
SET SESSION group_concat_max_len = 1000000;

UPDATE page_translations t
INNER JOIN pages p ON p.id = t.page_id AND p.code = 'home'
INNER JOIN (
  SELECT CONCAT('[', GROUP_CONCAT(noeud ORDER BY rang SEPARATOR ','), ']') AS composition
  FROM (
    SELECT j.rang, CASE
        WHEN j.section LIKE 'block:%' THEN CONCAT('{"type":"library","props":{"ref":"', SUBSTRING(j.section, 7), '"}}')
        ELSE CONCAT('{"id":"accueil', j.rang, '","type":"', m.type, '","version":1,"props":{}}')
      END AS noeud
    FROM settings s
    INNER JOIN JSON_TABLE(s.value, '$[*]' COLUMNS (
      rang FOR ORDINALITY,
      section VARCHAR(40) PATH '$.section',
      actif VARCHAR(5) PATH '$.enabled'
    )) j
    LEFT JOIN (
      SELECT 'hero' AS section, 'accueil-banniere' AS type
      UNION ALL SELECT 'vitrine', 'vitrine'
      UNION ALL SELECT 'triptyque', 'triptyque'
      UNION ALL SELECT 'galeries', 'galeries'
      UNION ALL SELECT 'boutique', 'bande-boutique'
      UNION ALL SELECT 'atelier', 'atelier'
      UNION ALL SELECT 'actus', 'derniers-articles'
      UNION ALL SELECT 'contact', 'accueil-contact'
    ) m ON m.section = j.section COLLATE utf8mb4_unicode_ci
    WHERE s.`key` = 'home.layout'
      AND COALESCE(j.actif, 'true') NOT IN ('false', '0')
      -- Un bloc supprimé de la bibliothèque laissait sa référence derrière lui.
      AND (m.type IS NOT NULL OR EXISTS (
        SELECT 1 FROM content_blocks b
        WHERE CONCAT('block:', b.id) COLLATE utf8mb4_unicode_ci = j.section COLLATE utf8mb4_unicode_ci
      ))
  ) noeuds
) c ON c.composition IS NOT NULL
SET t.blocks = c.composition;

-- Le slug d'une page à code fixe ne sert à rien d'autre qu'à être unique : il
-- cède la place à celui d'une actu, qui est une adresse publique.
UPDATE page_translations t
INNER JOIN pages p ON p.id = t.page_id AND p.code IS NOT NULL
INNER JOIN post_translations a ON a.locale = t.locale AND a.slug = t.slug
SET t.slug = CONCAT('page-', p.code);

-- Une actu publiée sans date n'était pas visible : elle reste non publiée.
INSERT INTO pages (
  code, page_type, parent_id, position, cover_media_id, is_published, published_at,
  event_date, event_end_date, event_place, event_street, event_postal_code, event_city, event_country,
  event_url, event_status, event_organizer, event_organizer_url, event_price_cents,
  legacy_post_id, created_at, updated_at
)
SELECT
  NULL, 'page', n.id, a.id, a.cover_media_id, IF(a.published_at IS NULL, 0, a.is_published), a.published_at,
  a.event_date, a.event_end_date, a.event_place, a.event_street, a.event_postal_code, a.event_city, a.event_country,
  a.event_url, a.event_status, a.event_organizer, a.event_organizer_url, a.event_price_cents,
  a.id, a.created_at, a.updated_at
FROM posts a
INNER JOIN pages n ON n.code = 'news'
ORDER BY a.id;

-- Les blocs passent tels quels : sans section, ils se relisent sous le contenu.
INSERT INTO page_translations (
  page_id, locale, slug, title, excerpt, body, event_description, blocks, meta_title, meta_description
)
SELECT
  p.id, a.locale, IF(prise.page_id IS NULL, a.slug, CONCAT(LEFT(a.slug, 170), '-actu-', a.post_id)),
  a.title, a.excerpt, a.body, a.event_description, a.blocks, a.meta_title, a.meta_description
FROM post_translations a
INNER JOIN pages p ON p.legacy_post_id = a.post_id
LEFT JOIN page_translations prise ON prise.locale = a.locale AND prise.slug = a.slug;

-- L'historique d'une actu suit sa page ; ses versions portent les mêmes champs.
UPDATE revisions r
INNER JOIN pages p ON r.subject_type = 'post' AND r.subject_key = CAST(p.legacy_post_id AS CHAR) COLLATE utf8mb4_unicode_ci
SET r.subject_type = 'page', r.subject_key = CAST(p.id AS CHAR);
