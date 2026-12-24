<?php

/**
 * Tirages de l'œuvre, sous l'encart de prix : Fine Art, puis éditions limitées.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $t libellé traduit, déjà échappé
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Boutique\Domain\Shop\Product;
use APress\Boutique\Domain\Shop\ProductKind;
use APress\Core\I18n\Locale;
use APress\Galerie\Domain\Artwork;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var Artwork $oeuvre */
$oeuvre = $data['artwork'];
$cartAddUrl = is_string($data['cartAddUrl'] ?? null) ? $data['cartAddUrl'] : '';
$csrfToken = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
/** @var list<Product> $products */
$products = is_array($data['products'] ?? null) ? $data['products'] : [];

// On ne montre un groupe que s'il a quelque chose à vendre.
$tiragesFineArt = [];
$editionsLimitees = [];
foreach ($products as $product) {
    if (!$product->isPurchasable()) {
        continue;
    }

    if ($product->kind === ProductKind::Limited) {
        $editionsLimitees[] = $product;
    } else {
        $tiragesFineArt[] = $product;
    }
}
?>
<?php if ($tiragesFineArt !== [] || $editionsLimitees !== []) : ?>
<section class="reproductions">
  <h2><?= $t('artwork.prints_heading') ?></h2>

  <?php if ($tiragesFineArt !== []) : ?>
  <div class="repro-groupe">
    <h3><?= $t('artwork.fine_art_heading') ?></h3>
    <p class="repro-desc"><?= $t('artwork.fine_art_desc') ?></p>
    <?php // 2026-10-28 : l'information précède l'achat (L221-5 du Code de la consommation). ?>
    <?php if ($oeuvre->printsNoWithdrawal) : ?>
    <p class="repro-retractation"><?= $t('artwork.prints_no_withdrawal') ?></p>
    <?php endif; ?>
    <?php foreach ($tiragesFineArt as $product) : ?>
      <?= $partial('partials/boutique/variantes', [
          'product' => $product,
          'locale' => $locale,
          'cartAddUrl' => $cartAddUrl,
          'csrfToken' => $csrfToken,
      ]) ?>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if ($editionsLimitees !== []) : ?>
  <div class="repro-groupe">
    <h3><?= $t('artwork.limited_heading') ?></h3>
    <p class="repro-desc"><?= $t('artwork.limited_desc') ?></p>
    <?php foreach ($editionsLimitees as $product) : ?>
      <?php if ($product->editionsRemaining() !== null) : ?>
      <p class="edition"><?= $t('artwork.editions_remaining', ['count' => $product->editionsRemaining()]) ?></p>
      <?php endif; ?>
      <?= $partial('partials/boutique/variantes', [
          'product' => $product,
          'locale' => $locale,
          'cartAddUrl' => $cartAddUrl,
          'csrfToken' => $csrfToken,
      ]) ?>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
<?php endif; ?>
