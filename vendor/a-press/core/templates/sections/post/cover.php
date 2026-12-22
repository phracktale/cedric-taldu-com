<?php

/**
 * Section « Image de couverture » d'une actu.
 *
 * Reçoit les données de la page entière. Voir partials/composition.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Media\Media;
use APress\Core\Editorial\Post;
use APress\Core\I18n\Locale;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var Post $post */
$post = $data['post'];
/** @var Media|null $cover */
$cover = $data['cover'] ?? null;
?>
<?php if ($cover !== null) : ?>
  <div class="article-visuel">
    <?= $partial('partials/picture', [
        'media' => $cover,
        'locale' => $locale,
        'sizes' => '(max-width: 900px) 100vw, 66vw',
        'priority' => true,
        'label' => $post->title($locale),
    ]) ?>
  </div>
<?php endif; ?>
