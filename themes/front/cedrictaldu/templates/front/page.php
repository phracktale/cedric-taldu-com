<?php

/**
 * Une page du site, d'après sa composition : ses sections (partiels
 * sections/page/{nom}) et ses blocs, dans l'ordre voulu (spec 12, lot T4).
 *
 * @var array<string, mixed>          $data
 * @var App\Service\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Composition\Block;

/** @var list<array{section: string|null, blocks: list<Block>}> $segments */
$segments = $data['segments'];
/** @var list<string> $sections sections que ce type de page peut porter */
$sections = $data['sections'];
?>
<article class="wrap page-editoriale">
  <?php foreach ($segments as $segment) : ?>
  <?php if ($segment['section'] === null) : ?>
<div class="page-corps page-corps--blocs">
  <?= $partial('partials/blocks', [
      'blocks' => $segment['blocks'],
      'locale' => $data['locale'],
      'medias' => $data['blockMedias'] ?? [],
      'map' => $data['map'] ?? null,
      'pageData' => $data,
  ]) ?>
</div>
  <?php elseif (in_array($segment['section'], $sections, true)) : ?>
  <?= $partial('sections/page/' . $segment['section'], $data) ?>
  <?php endif; ?>
  <?php endforeach; ?>
</article>
