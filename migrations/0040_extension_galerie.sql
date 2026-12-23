-- Les galeries et les œuvres deviennent l'extension A-Press « galerie » (spec 13,
-- lot A3). Déclarée ACTIVE dans la même livraison que le déplacement de ses
-- routes, comme la boutique (0032) : rien ne disparaît du site en ligne. Ses
-- tables sont celles des migrations 0002 et suivantes : bin/migrate.php les fait
-- adopter par l'extension, sans les toucher.
-- INSERT IGNORE : si l'administrateur a déjà changé l'état, on ne l'écrase pas.
INSERT IGNORE INTO core_extensions (name, active, version, changed_at)
VALUES ('galerie', 1, '1.0.0', UTC_TIMESTAMP());
