<?php

/**
 * Fil d'Ariane d'une page : l'accueil, ses pages parentes, elle-même.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $t
 */

declare(strict_types=1);

use APress\Core\Editorial\Page;
use APress\Core\I18n\Locale;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var Page $page */
$page = $data['page'];
/** @var list<Page> $parentes */
$parentes = $data['ancestors'] ?? [];
$langue = ['locale' => $locale->value];
?>
<nav class="fil" aria-label="<?= $t('nav.breadcrumb') ?>">
  <ol>
    <li><a href="<?= attr($url->route('home', $langue)) ?>"><?= $t('nav.home') ?></a></li>
    <?php foreach ($parentes as $parente) : ?>
    <li><a href="<?= attr($url->route($parente->routeName(), [...$parente->routeParameters($locale), ...$langue])) ?>"><?= e($parente->title($locale)) ?></a></li>
    <?php endforeach; ?>
    <li><?= e($page->title($locale)) ?></li>
  </ol>
</nav>
