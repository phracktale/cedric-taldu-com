<?php

/**
 * Édition d'un bloc réutilisable (retours du 2026-09-25) : nom, puis contenu
 * et design par langue dans l'éditeur de blocs. Sans traduction anglaise, le
 * contenu français est rendu.
 *
 * @var array<string, mixed> $data
 * @var callable             $partial
 */

declare(strict_types=1);

use APress\Core\Composition\ContentBlock;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
/** @var ContentBlock $bloc */
$bloc = $data['bloc'];
$langues = ['fr' => 'Français', 'en' => 'Anglais'];
?>
<div class="admin-page">
    <p><a href="<?= attr($base . '/admin/blocs') ?>">← Tous les blocs</a></p>
    <h1><?= e($bloc->name) ?></h1>

    <p class="aide">
        Faites glisser un élément de la palette, ou cliquez dessus : bloc simple, structure ou modèle
        prêt à remplir. « Réglages » ouvre le contenu et le design de chacun. Placez ensuite ce bloc
        dans l’accueil ou dans une template.
    </p>

    <form method="post" action="<?= attr($base . '/admin/blocs/' . $bloc->id) ?>" data-autosave class="formulaire" enctype="multipart/form-data">
        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">

        <?php if (is_string($data['erreur'] ?? null)) : ?>
        <p class="erreur" role="alert"><?= e($data['erreur']) ?></p>
        <?php endif; ?>

        <p class="champ">
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" maxlength="120" required value="<?= attr($bloc->name) ?>">
        </p>

        <div data-onglets-langue>
        <?php foreach ($langues as $langue => $libelle) : ?>
            <section class="panneau-langue" data-langue="<?= attr($langue) ?>" data-libelle="<?= attr($libelle) ?>">
                <fieldset>
                    <legend><?= e($libelle) ?></legend>
                    <p class="champ">
                        <label for="blocs_<?= attr($langue) ?>">Contenu<?php if ($langue === 'en') : ?> (vide : le français est affiché)<?php endif; ?></label>
                        <?= $partial('admin/composition/editeur', [
                            'id' => 'blocs_' . $langue,
                            'nom' => 'blocs_' . $langue,
                            'valeur' => $bloc->rawJson($langue),
                            'blocs' => $data['blockTypes'],
                            'medias' => $base . '/admin/medias/choix',
                        ]) ?>
                    </p>
                </fieldset>
            </section>
        <?php endforeach; ?>
        </div>

        <?= $partial('admin/partials/media-champ', [
            'nom' => 'illustration',
            'legende' => 'Illustration dans la palette (facultative)',
            'valeur' => $bloc->illustrationId === null ? '' : (string) $bloc->illustrationId,
            'base' => $base,
        ]) ?>

        <p class="actions"><button type="submit" class="bouton">Enregistrer le bloc</button></p>
    </form>

    <form method="post" action="<?= attr($base . '/admin/blocs/' . $bloc->id . '/suppression') ?>"
          data-confirmation="Supprimer ce bloc ? Il disparaîtra des pages où il est placé.">
        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
        <button type="submit" class="lien-bouton lien-danger">Supprimer le bloc</button>
    </form>
</div>
