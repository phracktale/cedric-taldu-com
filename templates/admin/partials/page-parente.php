<?php

/**
 * Choix de la page parente, dans l'ordre et les niveaux de la liste des pages.
 *
 *  - parents  pages possibles, avec leur niveau
 *  - parent   identifiant choisi, ou vide
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

/** @var list<array<string, mixed>> $parents */
$parents = $data['parents'];
?>
<p class="champ">
    <label for="parent">Page parente</label>
    <select id="parent" name="parent">
        <option value="">Aucune</option>
        <?php foreach ($parents as $page) : ?>
        <option value="<?= attr($page['id']) ?>"<?php if ((string) $page['id'] === $data['parent']) : ?> selected<?php endif; ?>><?= e(str_repeat('— ', (int) $page['depth']) . ($page['translations']['fr']['title'] ?? $page['code'] ?? 'Sans titre')) ?></option>
        <?php endforeach; ?>
    </select>
    <span class="champ-aide">La page paraît dans la liste d’une rubrique parente, et son fil d’Ariane passe par elle.</span>
</p>
