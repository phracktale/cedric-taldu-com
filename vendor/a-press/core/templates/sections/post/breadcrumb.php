<?php

/**
 * Section « Fil d’Ariane » d'une actu.
 *
 * Reçoit les données de la page entière. Voir partials/composition.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Editorial\Post;
use APress\Core\I18n\Locale;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var Post $post */
$post = $data['post'];
/** @var string $listUrl */
$listUrl = $data['listUrl'];
?>
<nav class="fil" aria-label="<?= $t('nav.breadcrumb') ?>">
  <ol>
    <li><a href="<?= attr($url->route('home', ['locale' => $locale->value])) ?>"><?= $t('nav.home') ?></a></li>
    <li><a href="<?= attr($listUrl) ?>"><?= $t('nav.news') ?></a></li>
    <li><?= e($post->title($locale)) ?></li>
  </ol>
</nav>
