<?php

/**
 * Introduction de la page contact, au-dessus du formulaire. HTML assaini à
 * l'écriture ; rien si la page n'a pas de contenu.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Editorial\Page;

/** @var Page $page */
$page = $data['page'];
$contenu = $page->body($data['locale']);
?>
<?php if ($contenu !== null && $contenu !== '') : ?>
<div class="contact-intro">
  <?= richText($contenu) ?>
</div>
<?php endif; ?>
