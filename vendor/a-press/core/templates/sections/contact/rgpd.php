<?php

/**
 * Section « Mention sur les données » du modèle « Contact » (retours du 2026-09-25).
 *
 * Reçoit les données de la page entière ; l'ordre et la présence des
 * sections viennent du modèle composé en back-office. Voir front/contact.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\I18n\Locale;

/** @var Locale $locale */
$locale = $data['locale'];
?>
<p class="contact-rgpd">
  <?= $t('contact.rgpd') ?>
  <a href="<?= attr($url->route('page.privacy', ['locale' => $locale->value])) ?>">
    <?= $t('contact.learn_more') ?>
  </a>
</p>
