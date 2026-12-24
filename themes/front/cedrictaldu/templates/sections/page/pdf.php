<?php

/**
 * Section « Lien PDF (CGV) » du modèle « Page » (retours du 2026-09-25).
 *
 * Reçoit les données de la page entière ; l'ordre et la présence des
 * sections viennent du modèle composé en back-office. Voir front/page.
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
/** @var Page $page */
$page = $data['page'];
/** @var Media|null $cover image de couverture téléversée en back-office */
$cover = $data['cover'] ?? null;
$cgvPdf = ($data['termsPdf'] ?? null) instanceof APress\Boutique\Domain\Order\TermsPdf ? $data['termsPdf']->path($locale) : null;
?>
<?php // Document déposé en back-office (livret…), sinon la version PDF des CGV. ?>
<?php if ($page->hasAttachment()) : ?>
<p class="page-pdf">
  <a class="btn btn-vide" target="_blank" rel="noopener"
     href="<?= attr($url->route('page.document', ['code' => $page->documentKey()])) ?>">
    <?php if ($page->code === 'booklet') : ?><?= $t('page.download_booklet') ?><?php elseif ($page->code === 'terms') : ?><?= $t('page.download_pdf') ?><?php else : ?><?= $t('page.download_document') ?><?php endif; ?>
  </a>
</p>
<?php elseif ($page->code === 'terms' && $cgvPdf !== null) : ?>
<p class="page-pdf">
  <a class="btn btn-vide" target="_blank" rel="noopener"
     href="<?= attr($url->asset($cgvPdf)) ?>">
    <?= $t('page.download_pdf') ?>
  </a>
</p>
<?php endif; ?>
