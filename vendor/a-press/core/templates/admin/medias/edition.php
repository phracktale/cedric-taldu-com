<?php

/**
 * Fiche d'edition d'une image.
 *
 * Tout ce qui compte se fait SANS JavaScript (04-back-office §12) : texte
 * alternatif et legende par langue, copyright, point focal, remplacement du
 * fichier. Le recadrage, lui, est une amelioration — il exige de tracer une
 * zone a la souris — et son panneau reste masque tant que le module admin.js ne
 * l'a pas active. Le point focal joue le role de cadrage pour qui n'a pas JS.
 *
 * @var array<string, mixed>          $data
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Ui\Html;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';

/** @var array<string, mixed> $media */
$media = is_array($data['media'] ?? null) ? $data['media'] : [];

/** @var array<string, array{alt: string, caption: string|null}> $traductions */
$traductions = is_array($data['traductions'] ?? null) ? $data['traductions'] : [];

/** @var list<array{label: string, url: string}> $usages */
$usages = is_array($data['usages'] ?? null)
    ? $data['usages']
    : [];

$id = (int) ($media['id'] ?? 0);
$largeur = (int) ($media['width'] ?? 0);
$hauteur = (int) ($media['height'] ?? 0);
$totalUsages = count($usages);

$langues = ['fr' => 'Français', 'en' => 'English'];

$valeur = static function (string $langue, string $colonne) use ($traductions): string {
    $traduction = $traductions[$langue] ?? [];

    return is_array($traduction) && is_string($traduction[$colonne] ?? null) ? $traduction[$colonne] : '';
};

?>
<div class="admin-page admin-page--etroite">
    <p><a href="<?= Html::attr($base . '/admin/medias') ?>">&larr; Médiathèque</a></p>

    <h1>Modifier une image</h1>

    <?php if (is_string($data['succes'] ?? null)) : ?>
    <p class="succes" role="status"><?= Html::e($data['succes']) ?></p>
    <?php endif; ?>

    <?php if (is_string($data['erreur'] ?? null)) : ?>
    <p class="erreur" role="alert"><?= Html::e($data['erreur']) ?></p>
    <?php endif; ?>

    <figure class="media-apercu">
        <img src="<?= Html::attr($data['apercu'] ?? '') ?>"
             alt="<?= Html::attr($valeur('fr', 'alt')) ?>"
             width="<?= Html::attr($largeur) ?>" height="<?= Html::attr($hauteur) ?>"
             data-cropper-image>
        <figcaption>
            <?= Html::e($media['original_name'] ?? 'Sans nom') ?> — <?= Html::e($largeur) ?> × <?= Html::e($hauteur) ?> px
        </figcaption>
    </figure>

    <?php
    // Panneau de recadrage : masque par defaut, revele par admin.js. La scene et
    // ses reperes sont pilotes en JS (positions posees via element.style, jamais
    // en attribut inline — CSP stricte, 06-securite §8).
    ?>
    <section class="media-recadrage" data-cropper hidden aria-label="Recadrer l’image">
        <h2>Recadrer</h2>
        <p class="champ-aide">
            Tracez la zone à conserver sur l’image ci-dessus, puis recadrez. Les
            déclinaisons sont régénérées et le point focal est réinitialisé.
        </p>
        <form method="post" action="<?= Html::attr($base . '/admin/medias/' . $id . '/recadrage') ?>"
              data-cropper-form>
            <input type="hidden" name="_token" value="<?= Html::attr($jeton) ?>">
            <input type="hidden" name="crop_x" value="" data-cropper-input="x">
            <input type="hidden" name="crop_y" value="" data-cropper-input="y">
            <input type="hidden" name="crop_w" value="" data-cropper-input="w">
            <input type="hidden" name="crop_h" value="" data-cropper-input="h">
            <p class="actions">
                <button type="submit" class="bouton" data-cropper-submit disabled>Recadrer</button>
                <button type="button" class="bouton bouton--secondaire" data-cropper-reset>Annuler la sélection</button>
            </p>
        </form>
    </section>

    <?php if (is_string($media['source_storage_path'] ?? null)) : ?>
    <?php // Recadrage réversible (revue du 2026-09-24) : l'original est gardé de côté. ?>
    <form method="post" action="<?= Html::attr($base . '/admin/medias/' . $id . '/original') ?>" class="media-original">
        <input type="hidden" name="_token" value="<?= Html::attr($jeton) ?>">
        <p class="champ-aide">Cette image a été recadrée ; l’original est conservé.</p>
        <p class="actions">
            <button type="submit" class="bouton bouton--secondaire">Rétablir l’original</button>
        </p>
    </form>
    <?php endif; ?>

    <form method="post" action="<?= Html::attr($base . '/admin/medias/' . $id) ?>" data-autosave class="formulaire" data-surveiller>
        <input type="hidden" name="_token" value="<?= Html::attr($jeton) ?>">

        <div data-onglets-langue>
        <?php foreach ($langues as $langue => $libelle) : ?>
            <section class="panneau-langue" data-langue="<?= Html::attr($langue) ?>" data-libelle="<?= Html::attr($libelle) ?>">
                <fieldset>
                    <legend><?= Html::e($libelle) ?></legend>

                    <p class="champ">
                        <label for="alt_<?= Html::attr($langue) ?>">Texte alternatif</label>
                        <input type="text" id="alt_<?= Html::attr($langue) ?>" name="alt_<?= Html::attr($langue) ?>"
                               value="<?= Html::attr($valeur($langue, 'alt')) ?>" maxlength="255">
                        <span class="champ-aide">Décrit l’image pour les lecteurs d’écran et les moteurs.</span>
                    </p>

                    <p class="champ">
                        <label for="caption_<?= Html::attr($langue) ?>">Légende</label>
                        <input type="text" id="caption_<?= Html::attr($langue) ?>" name="caption_<?= Html::attr($langue) ?>"
                               value="<?= Html::attr($valeur($langue, 'caption')) ?>" maxlength="255">
                    </p>
                </fieldset>
            </section>
        <?php endforeach; ?>
        </div>

        <fieldset>
            <legend>Crédit et cadrage</legend>

            <p class="champ">
                <label for="copyright">Copyright</label>
                <input type="text" id="copyright" name="copyright"
                       value="<?= Html::attr($media['copyright'] ?? '') ?>" maxlength="190">
                <span class="champ-aide">Mention de crédit, la même dans toutes les langues. Exemple : © Prénom Nom.</span>
            </p>

            <div class="grille-champs">
                <p class="champ">
                    <label for="focal_x">Point focal — horizontal (%)</label>
                    <input type="number" id="focal_x" name="focal_x" min="0" max="100"
                           value="<?= Html::attr($media['focal_x'] ?? '') ?>">
                </p>
                <p class="champ">
                    <label for="focal_y">Point focal — vertical (%)</label>
                    <input type="number" id="focal_y" name="focal_y" min="0" max="100"
                           value="<?= Html::attr($media['focal_y'] ?? '') ?>">
                </p>
            </div>
            <span class="champ-aide">
                Le centre d’intérêt de l’image, pour que les vignettes recadrées ne coupent pas le sujet.
                Laissé vide, le centre est utilisé.
            </span>
        </fieldset>

        <p class="actions">
            <button type="submit" class="bouton">Enregistrer</button>
            <a class="bouton bouton--secondaire" href="<?= Html::attr($base . '/admin/medias') ?>">Retour à la liste</a>
        </p>
    </form>

    <section class="formulaire">
        <h2>Remplacer l’image</h2>
        <p class="champ-aide">
            Le nouveau fichier prend la place de celui-ci : les contenus qui l’emploient
            le suivent. Les déclinaisons sont régénérées et le point focal réinitialisé.
        </p>
        <form method="post" action="<?= Html::attr($base . '/admin/medias/' . $id . '/remplacement') ?>"
              enctype="multipart/form-data">
            <input type="hidden" name="_token" value="<?= Html::attr($jeton) ?>">
            <p class="champ">
                <label for="image">Nouveau fichier</label>
                <input type="file" id="image" name="image"
                       accept="image/jpeg,image/png,image/webp" required>
            </p>
            <p class="actions">
                <button type="submit" class="bouton bouton--secondaire">Remplacer</button>
            </p>
        </form>
    </section>

    <?php foreach ($data['panneaux'] ?? [] as $panneau) : ?>
        <?= $partial($panneau['template'], $panneau['data']) ?>
    <?php endforeach; ?>

    <section>
        <h2>Utilisation</h2>
        <?php if ($totalUsages === 0) : ?>
        <p class="aide">Cette image n’est employée nulle part.</p>

        <form method="post" action="<?= Html::attr($base . '/admin/medias/' . $id . '/suppression') ?>"
              data-confirmation="Supprimer définitivement cette image ?">
            <input type="hidden" name="_token" value="<?= Html::attr($jeton) ?>">
            <button type="submit" class="lien-bouton">Supprimer cette image</button>
        </form>
        <?php else : ?>
        <p>Utilisée par :</p>
        <ul>
            <?php foreach ($usages as $usage) : ?>
            <li><a href="<?= Html::attr($usage['url']) ?>"><?= Html::e($usage['label']) ?></a></li>
            <?php endforeach; ?>
        </ul>
        <p class="aide">Ouvrez chaque lien pour y retirer ou remplacer l’image ; elle pourra ensuite être supprimée.</p>
        <?php endif; ?>
    </section>
</div>
