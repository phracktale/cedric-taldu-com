<?php

/**
 * Section « Contenu » d'une actu.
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
?>
<div class="article-corps">
  <?= richText($post->body($locale)) ?>
</div>
