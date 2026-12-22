<?php

/**
 * Mediatheque.
 *
 * Le champ de televersement est un `<input type="file" multiple>` ordinaire :
 * le glisser-deposer de 04-back-office §7 est une amelioration du module JS, et
 * la page fonctionne entierement sans lui (§12).
 *
 * Les vignettes pointent le derive de 320 px, produit pour toutes les images
 * quelle que soit leur taille (Media::availableWidths()).
 *
 * @var array<string, mixed>          $data
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Media\UploadValidator;
use APress\Core\Ui\Html;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';

// Limite lue dans le validateur : le texte ne peut plus rester en retard sur
// elle (« 25 Mo » était resté affiché après le passage à 150 Mo).
$limiteMo = intdiv(UploadValidator::MAX_BYTES, 1024 * 1024);

/** @var list<array{template: string, data: array<string, mixed>}> $panneaux */
$panneaux = is_array($data['panneaux'] ?? null) ? $data['panneaux'] : [];

/** @var list<array<string, mixed>> $medias */
$medias = is_array($data['medias'] ?? null) ? $data['medias'] : [];

/** @var array<int, int> $usages */
$usages = is_array($data['usages'] ?? null) ? $data['usages'] : [];

/** @var list<array{nom: string, motif: string}> $refus */
$refus = is_array($data['refus'] ?? null) ? $data['refus'] : [];

?>
<div class="admin-page">
    <h1>Médiathèque</h1>

    <?php if (is_string($data['succes'] ?? null)) : ?>
    <p class="succes" role="status"><?= Html::e($data['succes']) ?></p>
    <?php endif; ?>

    <?php if (is_string($data['erreur'] ?? null)) : ?>
    <p class="erreur" role="alert"><?= Html::e($data['erreur']) ?></p>
    <?php endif; ?>

    <?php if ($refus !== []) : ?>
    <div class="erreur" role="alert">
        <p>Ces fichiers n’ont pas été acceptés :</p>
        <ul>
        <?php foreach ($refus as $refuse) : ?>
            <li><strong><?= Html::e($refuse['nom']) ?></strong> — <?= Html::e($refuse['motif']) ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <form method="post" action="<?= Html::attr($base . '/admin/medias') ?>"
          enctype="multipart/form-data" class="formulaire">
        <input type="hidden" name="_token" value="<?= Html::attr($jeton) ?>">

        <p class="champ">
            <label for="images">Ajouter des images</label>
            <input type="file" id="images" name="images[]" multiple
                   accept="image/jpeg,image/png,image/webp" required>
            <span class="champ-aide">
                JPEG, PNG ou WebP, <?= Html::e($limiteMo . ' Mo') ?> au maximum par fichier. Les fichiers
                affichés sur le site sont ré-encodés : les données de l’appareil photo, géolocalisation
                comprise, n’y figurent pas. L’original est conservé tel quel pour l’impression, hors
                du site public.
            </span>
        </p>

        <p class="actions">
            <button type="submit" class="bouton">Téléverser</button>
        </p>
    </form>

    <?php foreach ($panneaux as $panneau) : ?>
        <?= $partial($panneau['template'], $panneau['data']) ?>
    <?php endforeach; ?>

    <h2><?= Html::e($data['total'] ?? 0) ?> image(s)</h2>

    <?php if ($medias === []) : ?>
    <p class="aide">La médiathèque est vide.</p>
    <?php else : ?>
    <ul class="grille-medias">
    <?php foreach ($medias as $media) : ?>
        <li>
            <?php // Cliquer sur la vignette ouvre la fiche : edition, remplacement, recadrage. ?>
            <a class="vignette-media-lien" href="<?= Html::attr($base . '/admin/medias/' . $media['id']) ?>">
                <figure class="vignette-media">
                    <img src="<?= Html::attr($media['vignette']) ?>"
                         alt="<?= Html::attr($media['original_name'] ?? '') ?>"
                         width="320" loading="lazy">

                    <figcaption>
                        <?= Html::e($media['original_name'] ?? 'Sans nom') ?><br>
                        <?= Html::e($media['width']) ?> × <?= Html::e($media['height']) ?> px
                        <?php if (($usages[$media['id']] ?? 0) > 0) : ?>
                        <br><span class="pastille">utilisée <?= Html::e($usages[$media['id']]) ?> fois</span>
                        <?php endif; ?>
                    </figcaption>
                </figure>
            </a>
        </li>
    <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>
