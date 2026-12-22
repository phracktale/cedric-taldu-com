<?php

/**
 * Fiche d'une template : son titre et sa composition, dans l'éditeur du cœur
 * (admin/composition/editeur).
 *
 * @var array<string, mixed> $data
 * @var callable             $partial
 */

declare(strict_types=1);

use APress\Core\Composition\Template;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
/** @var Template $template */
$template = $data['template'];
$erreur = is_string($data['erreur'] ?? null) ? $data['erreur'] : null;
?>
<div class="admin-page">
    <p class="fil"><a href="<?= attr($base) ?>/admin/templates">Templates</a></p>
    <h1><?= e($template->title) ?></h1>
    <p class="aide">
        Template de type « <?= e($template->kind->label()) ?> ». Faites glisser un élément de la palette dans la
        composition ou dans une colonne, ou cliquez dessus : il s’ajoute là où « La palette ajoute ici »
        est affiché. Blocs, structures et modèles se posent autant de fois que nécessaire ; une section
        liée à la page, une seule fois.
    </p>
    <noscript><p class="erreur">L’éditeur demande JavaScript : sans lui, ce champ contient le JSON de la composition.</p></noscript>

    <?php if ($erreur !== null) : ?>
    <p class="erreur" role="alert"><?= e($erreur) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= attr($base . '/admin/templates/' . $template->id) ?>" data-autosave class="formulaire">
        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
        <p class="champ">
            <label for="titre">Titre</label>
            <input type="text" id="titre" name="titre" maxlength="120" required value="<?= attr($template->title) ?>">
        </p>

        <p class="champ">
            <label for="composition">Composition</label>
            <?= $partial('admin/composition/editeur', [
                'id' => 'composition',
                'nom' => 'composition',
                'valeur' => json_encode($template->composition, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'blocs' => $data['blockTypes'],
                'medias' => $base . '/admin/medias/choix',
                'sections' => $data['sections'] ?? [],
                'bibliotheque' => $data['bibliotheque'] ?? [],
            ]) ?>
        </p>

        <p class="actions"><button type="submit" class="bouton">Enregistrer la template</button></p>
    </form>
</div>
