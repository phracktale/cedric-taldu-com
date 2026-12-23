<?php

/**
 * Section « De la même série » du modèle « Œuvre » (retours du 2026-09-25).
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
<?php if ($liees !== []) : ?>
<section class="liees">
  <div class="wrap">
    <h2><?= $t('artwork.related') ?></h2>
    <div class="liees-grid">
      <?php foreach ($liees as $liee) : ?>
        <?= $partial('partials/artwork-card', [
            'context' => 'liees',
            'artwork' => $liee,
            'locale' => $locale,
            'media' => $medias[$liee->primaryMediaId] ?? null,
            'class' => 'liee',
        ]) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
