-- Lot A2 (spec 13) : un message de contact se rattache à un élément quelconque
-- du site, et non plus à une œuvre. La référence est un texte (« artwork:12 ») :
-- la table appartient au cœur, qui ne connaît pas les œuvres.

ALTER TABLE contact_messages ADD COLUMN context_ref VARCHAR(80) NULL AFTER id;

UPDATE contact_messages SET context_ref = CONCAT('artwork:', artwork_id) WHERE artwork_id IS NOT NULL;

ALTER TABLE contact_messages DROP FOREIGN KEY fk_msg_art, DROP COLUMN artwork_id;
