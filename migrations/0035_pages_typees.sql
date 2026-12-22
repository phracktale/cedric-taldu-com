-- Pages créées en back-office (spec 12, lot T4) : un type, la template dont la
-- composition a été copiée (pour information, aucun lien vivant), une page
-- parente et un rang. Une page libre n'a pas de code ; les cinq pages fixes
-- gardent le leur, dont leurs routes dépendent.
--
-- Pas de clef étrangère vers core_templates : la table appartient au cœur, et
-- une template supprimée n'enlève rien aux pages qui en sont issues.
ALTER TABLE pages
  MODIFY COLUMN code VARCHAR(60) NULL,
  ADD COLUMN page_type VARCHAR(20) NOT NULL DEFAULT 'page' AFTER code,
  ADD COLUMN template_id INT UNSIGNED NULL AFTER page_type,
  ADD COLUMN parent_id INT UNSIGNED NULL AFTER template_id,
  ADD COLUMN position INT UNSIGNED NOT NULL DEFAULT 0 AFTER parent_id,
  ADD CONSTRAINT fk_page_parent FOREIGN KEY (parent_id) REFERENCES pages (id) ON DELETE SET NULL;

-- L'ordre affiché jusqu'ici était celui de la création.
UPDATE pages SET position = id;
