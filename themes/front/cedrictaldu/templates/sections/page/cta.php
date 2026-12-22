<?php

/**
 * Bouton de fin d'actualité (écran Apparence), absent tant qu'il n'est pas réglé.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

?>
<?php if (is_array($data['endCta'] ?? null)) : ?>
  <?= $partial('partials/cta', [...$data['endCta'], 'class' => 'article-cta']) ?>
<?php endif; ?>
