<?php

/**
 * En-tête du thème neutre : espace client et panier. La pastille est mise à jour
 * par cart.js après un ajout, et par l'état du visiteur sur une page statique.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $t libellé traduit, déjà échappé
 */

declare(strict_types=1);

use APress\Core\I18n\Locale;

/** @var Locale $locale */
$locale = $data['locale'];
$cartCount = is_int($data['cartCount'] ?? null) ? $data['cartCount'] : 0;
?>
<a class="panier-lien compte-lien" href="<?= attr($url->route('account.index', ['locale' => $locale->value])) ?>"><?= $t('nav.account') ?></a>
<a class="panier-lien" href="<?= attr($url->route('cart.show', ['locale' => $locale->value])) ?>">
  <?= $t('nav.cart') ?>
  <span class="pastille-panier" data-cart-count<?php if ($cartCount === 0) : ?> hidden<?php endif; ?>><?= e($cartCount) ?></span>
</a>
