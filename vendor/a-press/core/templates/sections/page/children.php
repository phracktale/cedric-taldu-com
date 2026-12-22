<?php

/**
 * Pages rangées sous une rubrique, publiées, dans l'ordre du back-office.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Media\Media;
use APress\Core\Editorial\Page;
use APress\Core\I18n\Locale;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var list<Page> $enfants */
$enfants = $data['children'] ?? [];
/** @var array<int, Media> $medias */
$medias = $data['blockMedias'] ?? [];
?>
<?php if ($enfants !== []) : ?>
<ul class="page-enfants">
  <?php foreach ($enfants as $enfant) : ?>
    <?php $visuel = $medias[$enfant->coverMediaId ?? 0] ?? null; ?>
    <?php $resume = $enfant->translations->for($locale)->metaDescription; ?>
  <li>
    <a href="<?= attr($url->route($enfant->routeName(), [...$enfant->routeParameters($locale), 'locale' => $locale->value])) ?>">
      <?php if ($visuel !== null) : ?>
      <?= $partial('partials/picture', ['media' => $visuel, 'locale' => $locale, 'sizes' => '(max-width: 640px) 100vw, 20rem']) ?>
      <?php endif; ?>
      <h2><?= e($enfant->title($locale)) ?></h2>
      <?php if ($resume !== null && $resume !== '') : ?>
      <p><?= e($resume) ?></p>
      <?php endif; ?>
    </a>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif; ?>
