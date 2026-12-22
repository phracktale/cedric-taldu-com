<?php

/**
 * Choix du type de page et de sa template. Sans JavaScript, les templates sont
 * rangées par type et le serveur vérifie l'accord ; avec, admin.js ne montre que
 * celles du type choisi.
 *
 *  - type       type choisi
 *  - template   identifiant choisi, ou vide pour celle livrée avec le type
 *  - templates  templates actives par type
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

use APress\Core\Composition\Template;
use APress\Core\Composition\TemplateKind;

/** @var array<string, list<Template>> $templates */
$templates = $data['templates'];
?>
<p class="champ">
    <label for="type">Type de page</label>
    <select id="type" name="type" data-type-page="template">
        <?php foreach (TemplateKind::cases() as $type) : ?>
        <option value="<?= attr($type->value) ?>"<?php if ($type->value === $data['type']) : ?> selected<?php endif; ?>><?= e($type->label()) ?></option>
        <?php endforeach; ?>
    </select>
    <span class="champ-aide">Une rubrique liste les pages rangées sous elle ; une page contact porte le formulaire.</span>
</p>
<p class="champ">
    <label for="template">Template</label>
    <select id="template" name="template">
        <option value="">Celle livrée pour ce type</option>
        <?php foreach (TemplateKind::cases() as $type) : ?>
        <optgroup label="<?= attr($type->label()) ?>" data-type="<?= attr($type->value) ?>">
            <?php foreach ($templates[$type->value] ?? [] as $template) : ?>
            <option value="<?= attr($template->id) ?>"<?php if ((string) $template->id === $data['template']) : ?> selected<?php endif; ?>><?= e($template->title) ?></option>
            <?php endforeach; ?>
        </optgroup>
        <?php endforeach; ?>
    </select>
</p>
