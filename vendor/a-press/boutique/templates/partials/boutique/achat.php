<?php

/**
 * Bouton d'achat de l'œuvre, dans l'encart de prix de la fiche.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $t libellé traduit, déjà échappé
 */

declare(strict_types=1);

use APress\Core\I18n\Locale;
use APress\Galerie\Domain\Artwork;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var Artwork $oeuvre */
$oeuvre = $data['artwork'];
$cartAddUrl = is_string($data['cartAddUrl'] ?? null) ? $data['cartAddUrl'] : '';
$csrfToken = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
?>
<?php if ($oeuvre->isOversized && $oeuvre->isPurchasable()) : ?>
<p class="hors-gabarit"><?= $t('artwork.oversized') ?></p>
<?php endif; ?>

<?php // isPurchasable() : œuvre disponible ET dotée d'un prix. ?>
<?php if ($oeuvre->isPurchasable() && $cartAddUrl !== '') : ?>
<form method="post" action="<?= attr($cartAddUrl) ?>" data-cart-add class="achat">
  <input type="hidden" name="_token" value="<?= attr($csrfToken) ?>">
  <input type="hidden" name="kind" value="original">
  <input type="hidden" name="id" value="<?= attr($oeuvre->id) ?>">
  <?php if ($oeuvre->stockMode->isUnique()) : ?>
  <button type="submit" class="btn btn-plein"><?= $t('artwork.acquire_original') ?></button>
  <?php else : ?>
  <button type="submit" class="btn btn-plein"><?= $t('artwork.add_to_cart') ?></button>
  <?php endif; ?>
  <p class="achat-confirme" role="status" data-cart-confirm hidden>
    <?= $t('cart.added') ?>
    <a href="<?= attr($url->route('cart.show', ['locale' => $locale->value])) ?>"><?= $t('cart.view') ?></a>
  </p>
</form>
<?php endif; ?>
