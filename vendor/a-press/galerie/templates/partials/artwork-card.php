<?php

/**
 * Vignette d'œuvre : cadre blanc, visuel, légende.
 *
 * `.oeuvre > .cadre > .dessin`, puis `.legende` : titre, technique, dimensions,
 * et la disponibilité quand elle informe.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $t libellé traduit, déjà échappé
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Galerie\Domain\Artwork;
use APress\Core\I18n\Locale;

/** @var Artwork $artwork */
$artwork = $data['artwork'];
/** @var Locale $locale */
$locale = $data['locale'];
$media = $data['media'] ?? null;
$classe = is_string($data['class'] ?? null) ? $data['class'] : '';
$prioritaire = ($data['priority'] ?? false) === true;

$caracteristiques = array_filter([
    // Dans la langue de la page (2026-10-26).
    $artwork->techniqueLabel($locale),
    $artwork->dimensions?->format($locale),
]);

?>
<a class="oeuvre <?= attr($classe) ?>" href="<?= attr($url->route('artwork.show', ['locale' => $locale->value, 'slug' => $artwork->slug($locale)->value])) ?>">
  <div class="cadre"><?= $partial('partials/picture', [
      'media' => $media,
      'locale' => $locale,
      'label' => $artwork->title($locale),
      'priority' => $prioritaire,
      'sizes' => '(max-width: 700px) 100vw, 24rem',
  ]) ?></div>
  <p class="legende">
    <strong><?= e($artwork->caption($locale)) ?></strong>
    <?= e(implode(', ', $caracteristiques)) ?>
    <?php if ($artwork->isPurchasable()) : ?>
      <br><span class="dispo"><?= $t('artwork.original_available') ?></span>
    <?php endif; ?>
  </p>
</a>
