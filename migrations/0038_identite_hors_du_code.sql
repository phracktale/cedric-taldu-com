-- 0038_identite_hors_du_code.sql — le code ne nomme plus l'artiste (spec 13, lot A0)
--
-- Le code portait des valeurs par défaut : identité du site, zone de remise en
-- main propre, centre de la carte, PDF des CGV. Un site EN SERVICE (il a au
-- moins un compte) les reçoit comme réglages : rien ne change pour lui.
-- INSERT IGNORE : un réglage déjà saisi n'est jamais écrasé.
--
-- Une installation NEUVE n'a aucun compte à ce stade : elle ne reçoit rien, et
-- perd le vendeur et les CGV que les migrations 0019 et 0009 avaient posés.
--
-- RAPPEL : une migration fusionnée n'est JAMAIS modifiée. On en ajoute une.

INSERT IGNORE INTO settings (`key`, value, updated_at)
SELECT 'site.identity', '{"name":"Cédric Taldu","tagline":{"fr":"artiste plasticien — Amiens","en":"visual artist — Amiens, France"},"role":{"fr":"Artiste plasticien, Amiens, Hauts-de-France","en":"Visual artist, Amiens, France"},"city":"Amiens","since":2025,"home_title":{"fr":"Cédric Taldu | Artiste peintre et dessinateur à Amiens","en":"Cédric Taldu | Visual artist in Amiens, France"},"socials":[]}', NOW()
FROM DUAL WHERE EXISTS (SELECT 1 FROM users);

INSERT IGNORE INTO settings (`key`, value, updated_at)
SELECT 'shipping.hand_delivery', '{"lat":49.8942,"lng":2.2957,"radius_km":30,"place":"Amiens"}', NOW()
FROM DUAL WHERE EXISTS (SELECT 1 FROM users);

INSERT IGNORE INTO settings (`key`, value, updated_at)
SELECT 'map', '{"lat":49.8941,"lng":2.2958,"zoom":12,"markers":[]}', NOW()
FROM DUAL WHERE EXISTS (SELECT 1 FROM users);

INSERT IGNORE INTO settings (`key`, value, updated_at)
SELECT 'shop.terms_pdf', '{"fr":"documents/cgv-cedric-taldu-fr.pdf","en":"documents/cgv-cedric-taldu-en.pdf"}', NOW()
FROM DUAL WHERE EXISTS (SELECT 1 FROM users);

DELETE FROM settings
WHERE `key` = 'shop.seller' AND NOT EXISTS (SELECT 1 FROM users);

UPDATE page_translations t
INNER JOIN pages p ON p.id = t.page_id AND p.code = 'terms'
SET t.body = IF(t.locale = 'fr',
  '<p>Conditions générales de vente. À compléter en back-office.</p>',
  '<p>Terms and conditions of sale. To be completed in the back office.</p>')
WHERE NOT EXISTS (SELECT 1 FROM users);
