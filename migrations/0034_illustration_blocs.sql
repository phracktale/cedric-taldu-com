-- Illustration d'un bloc de la bibliothèque (spec 12, lot T3) : l'image qui le
-- fait reconnaître dans la palette et dans une composition.
ALTER TABLE content_blocks
  ADD COLUMN illustration_media_id INT UNSIGNED NULL AFTER name,
  ADD CONSTRAINT fk_content_block_illustration FOREIGN KEY (illustration_media_id) REFERENCES media (id) ON DELETE SET NULL;
