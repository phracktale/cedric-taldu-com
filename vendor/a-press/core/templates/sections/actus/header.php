<?php

/**
 * Titre de la page Actus.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Editorial\Page;

/** @var Page $page */
$page = $data['page'];
?>
<section class="page-head wrap">
  <p class="eyebrow"><?= $t('blog.journal') ?></p>
  <h1><?= e($page->title($data['locale'])) ?></h1>
</section>
