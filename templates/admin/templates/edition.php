<?php

/**
 * Fiche d'une template : son titre et sa composition, par glisser-déposer. Une
 * section n'y figure qu'une fois ; un bloc, autant de fois qu'on veut.
 *
 * @var array<string, mixed> $data
 * @var callable             $partial
 */

declare(strict_types=1);

use APress\Core\Composition\SectionType;
use APress\Core\Composition\Template;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
/** @var Template $template */
$template = $data['template'];
/** @var array<string, SectionType> $sections */
$sections = is_array($data['sections'] ?? null) ? $data['sections'] : [];
/** @var list<array{item: array<string, string>, label: string}> $entrees */
$entrees = is_array($data['entrees'] ?? null) ? $data['entrees'] : [];
$erreur = is_string($data['erreur'] ?? null) ? $data['erreur'] : null;
?>
<div class="admin-page">
    <p class="fil"><a href="<?= attr($base) ?>/admin/templates">Templates</a></p>
    <h1><?= e($template->title) ?></h1>
    <p class="aide">
        Template de type « <?= e($template->kind->label()) ?> ». Faites glisser les sections et les blocs
        dans la composition, puis réordonnez-les. Au clavier ou sur tablette, utilisez « Ajouter » et
        les flèches. Une section marquée « obligatoire » reste toujours présente.
    </p>
    <noscript><p class="erreur">Le glisser-déposer demande JavaScript.</p></noscript>

    <?php if ($erreur !== null) : ?>
    <p class="erreur" role="alert"><?= e($erreur) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= attr($base . '/admin/templates/' . $template->id) ?>" data-autosave class="formulaire">
        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
        <p class="champ">
            <label for="titre">Titre</label>
            <input type="text" id="titre" name="titre" maxlength="120" required value="<?= attr($template->title) ?>">
        </p>

        <div class="composer" data-composer>
            <aside class="composer-palette" aria-label="Éléments disponibles">
                <h2>Sections</h2>
                <ul>
                    <?php foreach ($sections as $cle => $section) : ?>
                    <?= $partial('admin/partials/composer-source', ['item' => ['type' => $cle], 'label' => $section->label]) ?>
                    <?php endforeach; ?>
                </ul>
                <?= $partial('admin/partials/composer-blocs', ['bibliotheque' => $data['bibliotheque'] ?? [], 'modeles' => $data['presets'] ?? [], 'basePath' => $base]) ?>
            </aside>

            <div class="composer-zones">
                <section class="composer-bloc">
                    <h2>Composition</h2>
                    <ol class="composer-zone" data-composer-zone data-name="composition" data-unique="sections" aria-label="Composition de la template">
                        <?php foreach ($entrees as $entree) : ?>
                        <?= $partial('admin/partials/composer-entree', $entree) ?>
                        <?php endforeach; ?>
                    </ol>
                    <input type="hidden" name="composition" value="<?= attr(json_encode(array_column($entrees, 'item'), JSON_THROW_ON_ERROR)) ?>">
                </section>
            </div>
        </div>

        <p class="actions"><button type="submit" class="bouton">Enregistrer la template</button></p>
    </form>
</div>
