<?php

/**
 * Section « Document PDF » du modèle « Page » (retours du 2026-09-25).
 *
 * Reçoit les données de la page entière ; l'ordre et la présence des
 * sections viennent du modèle composé en back-office. Voir front/page.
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
<?php // Document déposé en back-office (livret…). ?>
<?php if ($page->hasAttachment()) : ?>
<p class="page-pdf">
  <a class="btn btn-vide" target="_blank" rel="noopener"
     href="<?= attr($url->route('page.document', ['code' => $page->documentKey()])) ?>">
    <?php if ($page->code === 'booklet') : ?><?= $t('page.download_booklet') ?><?php elseif ($page->code === 'terms') : ?><?= $t('page.download_pdf') ?><?php else : ?><?= $t('page.download_document') ?><?php endif; ?>
  </a>
</p>
<?php endif; ?>
