-- L'imprimeur à la demande devient l'extension A-Press « prodigi » (spec 13, lot
-- A4). Déclarée ACTIVE dans la même livraison que le déplacement de ses routes,
-- comme la boutique (0032) et la galerie (0040) : les tirages restent en vente.
-- INSERT IGNORE : si l'administrateur a déjà changé l'état, on ne l'écrase pas.
INSERT IGNORE INTO core_extensions (name, active, version, changed_at)
VALUES ('prodigi', 1, '1.0.0', UTC_TIMESTAMP());
