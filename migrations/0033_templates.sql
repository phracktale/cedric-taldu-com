-- Templates livrées par le cœur (lot T2), complétées des sections propres à ce
-- site : document PDF des pages, carte et mention RGPD du contact.
-- Seulement si personne ne les a déjà modifiées.
UPDATE core_template_compositions c
JOIN core_templates t ON t.id = c.template_id
SET c.nodes = '["header","cover","body","pdf"]'
WHERE t.code = 'page' AND c.locale = 'fr' AND c.nodes = '["header","cover","body"]';

UPDATE core_template_compositions c
JOIN core_templates t ON t.id = c.template_id
SET c.nodes = '["header","body","form","map","rgpd"]'
WHERE t.code = 'contact' AND c.locale = 'fr' AND c.nodes = '["header","body","form"]';
