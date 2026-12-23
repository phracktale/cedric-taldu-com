<?php

/**
 * Accueil — VITRINE : trois œuvres, celle du centre plus haute.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $t libellé traduit, déjà échappé
 * @var callable                      $partial
 */

declare(strict_types=1);

$locale = $data['locale'];
/** @var list<APress\Galerie\Domain\Artwork> $vitrine */
$vitrine = $data['vitrine'];
/** @var array<int, APress\Core\Media\Media> $medias */
$medias = $data['medias'];
?>
<?php if ($vitrine !== []) : ?>
<section class="vitrine wrap" aria-label="<?= $t('home.showcase_label') ?>">
  <div class="vitrine-grid">
    <?php foreach ($vitrine as $rang => $oeuvre) : ?>
      <?= $partial('partials/artwork-card', [
          'artwork' => $oeuvre,
          'locale' => $locale,
          'media' => $medias[$oeuvre->primaryMediaId] ?? null,
          'class' => $rang === 1 ? 'large' : '',
          'context' => $rang === 1 ? 'vitrine-large' : 'vitrine',
          'priority' => $rang < 2,
      ]) ?>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
