<?php

/**
 * Retour à la rubrique de la page ; rien pour une page qui n'est pas rangée.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Editorial\Page;
use APress\Core\Editorial\PageRole;
use APress\Core\I18n\Locale;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var Page $page */
$page = $data['page'];
/** @var list<Page> $parentes */
$parentes = $data['ancestors'] ?? [];
$rubrique = $parentes === [] ? null : $parentes[count($parentes) - 1];
?>
<?php if ($rubrique !== null) : ?>
<p class="article-retour">
  <a href="<?= attr($url->route($rubrique->routeName(), [...$rubrique->routeParameters($locale), 'locale' => $locale->value])) ?>"><?php if ($page->role() === PageRole::Article) : ?><?= $t('blog.back_to_list') ?><?php else : ?><?= e('← ' . $rubrique->title($locale)) ?><?php endif; ?></a>
</p>
<?php endif; ?>
