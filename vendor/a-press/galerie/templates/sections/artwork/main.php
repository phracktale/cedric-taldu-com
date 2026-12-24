<?php

/**
 * Section « Visuel, description, prix et disponibilité » du modèle « Œuvre » (retours du 2026-09-25).
 *
 * Reçoit les données de la page entière ; l'ordre et la présence des
 * sections viennent du modèle composé en back-office. Voir front/artwork.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $t libellé traduit, déjà échappé
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Galerie\Domain\Artwork;
use APress\Galerie\Domain\Category;
use APress\Core\Media\Media;
use APress\Core\I18n\Locale;
use APress\Core\Money;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var Artwork $oeuvre */
$oeuvre = $data['artwork'];
/** @var Category|null $rubrique */
$rubrique = $data['category'];
/** @var list<Artwork> $liees */
$liees = $data['related'];
/** @var array<int, Media> $medias */
$medias = $data['medias'];
$media = $medias[$oeuvre->primaryMediaId] ?? null;

?>
<div class="fiche wrap">
  <div class="visuel">
    <?php if ($media instanceof Media) : ?>
      <?php /* Sans JavaScript, le visuel ouvre l'image en pleine taille dans un
               nouvel onglet. */ ?>
      <a
        class="cadre"
        href="<?= attr($url->media($media->zoomFilename())) ?>"
        target="_blank"
        rel="noopener"
        data-zoom-src="<?= attr($url->media($media->zoomFilename())) ?>"
        data-zoom-alt="<?= attr($media->alt($locale)) ?>"
      ><?= $partial('partials/picture', [
          'media' => $media,
          'locale' => $locale,
          'label' => $oeuvre->title($locale),
          'priority' => true,
          // Largeur fixe par point de rupture, dérivés exacts (2026-09-28).
          'breakpoints' => APress\Core\Media\ImageBreakpoints::FICHE,
      ]) ?></a>
      <p class="vue-detail"><?= $t('artwork.zoom') ?></p>
    <?php else : ?>
      <div class="cadre"><?= $partial('partials/picture', [
          'media' => null,
          'locale' => $locale,
          'label' => $oeuvre->title($locale),
      ]) ?></div>
    <?php endif; ?>
  </div>

  <div class="infos">
    <?php if ($data['isTranslated'] === false) : ?>
    <p class="repli-langue">This text is only available in French.</p>
    <?php endif; ?>

    <?php if ($oeuvre->translations->for($locale)->eyebrow !== null) : ?>
    <p class="eyebrow"><?= e($oeuvre->translations->for($locale)->eyebrow) ?></p>
    <?php endif; ?>

    <h1><?= e($oeuvre->title($locale)) ?></h1>

    <?php if ($oeuvre->specifications($locale) !== '') : ?>
    <p class="specs"><?= e($oeuvre->specifications($locale)) ?></p>
    <?php endif; ?>

    <div class="texte">
      <?php if ($oeuvre->translations->for($locale)->description !== null) : ?>
        <?php /* HTML assaini À L'ÉCRITURE en back-office : la lecture affiche
                 (06-securite §2). Le re-échapper afficherait le balisage. */ ?>
        <p class="forte"><?= e(trim(strip_tags($oeuvre->translations->for($locale)->description))) ?></p>
      <?php endif; ?>
      <?php if ($oeuvre->translations->for($locale)->detail !== null) : ?>
        <p><?= e(trim(strip_tags($oeuvre->translations->for($locale)->detail))) ?></p>
      <?php endif; ?>
    </div>

    <section class="achat-oeuvre">
      <?php // Pièce originale, ou exemplaires (livre, objet) vendus en quantité (2026-10-27). ?>
      <?php if ($oeuvre->stockMode->isUnique()) : ?>
      <h2><?= $t('artwork.original_heading') ?></h2>
      <?php else : ?>
      <h2><?= $t('artwork.copies_heading') ?></h2>
      <?php endif; ?>

      <?php if ($oeuvre->price instanceof Money) : ?>
      <p class="prix"><?= money($oeuvre->price, $locale) ?></p>
      <?php endif; ?>

      <?php if ($oeuvre->status->hasBadge()) : ?>
      <p class="dispo<?= $oeuvre->isPurchasable() ? '' : ' vendue' ?>"><?= e($oeuvre->statusLabel($locale)) ?></p>
      <?php endif; ?>
      <?php if ($oeuvre->copiesLeft($locale) !== null) : ?>
      <p class="exemplaires"><?= e($oeuvre->copiesLeft($locale)) ?></p>
      <?php endif; ?>
      <?php // Bouton d'achat de l'extension qui vend (Site\ArtworkSeller). ?>
      <?php if (is_string($data['encartAchat'] ?? null)) : ?>
        <?= $partial($data['encartAchat'], $data) ?>
      <?php endif; ?>
    </section>
    <?php if (is_string($data['encartOffres'] ?? null)) : ?>
      <?= $partial($data['encartOffres'], $data) ?>
    <?php endif; ?>

    <?php // « Poser une question » — action tertiaire,
          // Sans JavaScript, lien vers le formulaire de contact
          // pré-rempli du contexte de l'œuvre. ?>
    <p class="poser-question">
      <a class="lien-question"
         href="<?= attr($url->route('contact.form', ['locale' => $locale->value]) . '?oeuvre=' . rawurlencode($oeuvre->slug($locale)->value)) ?>">
        <?= $t('artwork.ask_question') ?>
      </a>
    </p>
  </div>
</div>
