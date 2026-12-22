<?php

/**
 * Avertissement avant de réécrire la composition d'une page d'après une template.
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

use APress\Core\Composition\Template;
use APress\Core\Composition\TemplateKind;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
/** @var array<string, mixed> $page */
$page = $data['page'];
/** @var TemplateKind $type */
$type = $data['type'];
/** @var Template $template */
$template = $data['template'];
$titre = (string) ($page['translations']['fr']['title'] ?? $page['code'] ?? 'Sans titre');
$fiche = $base . '/admin/pages/' . $page['id'];
?>
<div class="admin-page">
    <p class="fil"><a href="<?= attr($base) ?>/admin/pages">Pages</a> › <a href="<?= attr($fiche) ?>"><?= e($titre) ?></a></p>
    <h1>Remplacer la composition</h1>

    <div class="erreur" role="alert">
        <p>
            La composition de « <?= e($titre) ?> » sera remplacée, en français et en anglais, par une copie de la
            template « <?= e($template->title) ?> » (type <?= e($type->label()) ?>). Les blocs ajoutés ou modifiés
            dans cette page disparaissent.
        </p>
    </div>
    <p>
        Le titre, le contenu, l’image de couverture, le PDF, l’adresse et le référencement ne changent pas. La version
        actuelle reste restaurable depuis <a href="<?= attr($base . '/admin/historique') ?>">l’historique</a>.
    </p>

    <form method="post" action="<?= attr($fiche . '/template') ?>" class="formulaire">
        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
        <input type="hidden" name="type" value="<?= attr($type->value) ?>">
        <input type="hidden" name="template" value="<?= attr($template->id) ?>">
        <input type="hidden" name="confirmation" value="1">
        <p class="actions">
            <button type="submit" class="bouton bouton--danger">Remplacer la composition</button>
            <a class="bouton bouton--secondaire" href="<?= attr($fiche) ?>">Annuler</a>
        </p>
    </form>
</div>
