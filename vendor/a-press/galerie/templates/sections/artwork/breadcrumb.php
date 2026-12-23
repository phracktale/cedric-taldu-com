<?php

/**
 * Section « Fil d’Ariane » du modèle « Œuvre » (retours du 2026-09-25).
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
?>
<div class="wrap">
  <nav class="fil" aria-label="<?= $t('nav.breadcrumb') ?>">
    <ol>
      <li><a href="<?= attr($url->route('home', ['locale' => $locale->value])) ?>"><?= $t('nav.home') ?></a></li>
      <li><a href="<?= attr($url->route('gallery.index', ['locale' => $locale->value])) ?>"><?= $t('nav.gallery') ?></a></li>
      <?php if ($rubrique !== null) : ?>
      <li><a href="<?= attr($url->route('category.show', ['locale' => $locale->value, 'slug' => $rubrique->slug($locale)->value])) ?>"><?= e($rubrique->title($locale)) ?></a></li>
      <?php endif; ?>
      <li><?= e($oeuvre->title($locale)) ?></li>
    </ol>
  </nav>
</div>
