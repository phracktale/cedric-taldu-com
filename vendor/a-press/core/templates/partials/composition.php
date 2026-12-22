<?php

/**
 * Composition d'une page, dans l'ordre voulu en back-office (spec 12, lots T4 et
 * T5) : ses sections, ses suites de blocs, et les blocs de l'accueil, qui
 * prennent toute la largeur et portent leur propre cadre.
 *
 * @var array<string, mixed> $data    page : données de la page entière ;
 *                                    classe : classe des suites de blocs ;
 *                                    large : la page n'a pas de cadre commun
 * @var callable             $partial
 */

declare(strict_types=1);

use APress\Core\Composition\Block;

/** @var array<string, mixed> $page */
$page = $data['page'];
/** @var list<array{section: string|null, full: bool, blocks: list<Block>}> $segments */
$segments = $page['segments'];
/** @var array<string, string> $sections section → gabarit, pour ce type de page */
$sections = $page['sections'];
$large = ($data['large'] ?? false) === true;
/** @var list<string> $cadrees sections qui portent déjà leur largeur */
$cadrees = is_array($data['cadrees'] ?? null) ? $data['cadrees'] : [];
$blocs = static fn (array $blocks): array => [
    'blocks' => $blocks,
    'locale' => $page['locale'],
    'medias' => $page['blockMedias'] ?? [],
    'map' => $page['map'] ?? null,
    'pageData' => $page,
];
?>
<?php foreach ($segments as $segment) : ?>
  <?php if ($segment['full']) : ?>
  <?= $partial('partials/blocks', $blocs($segment['blocks'])) ?>
  <?php elseif ($segment['section'] === null) : ?>
<div class="<?= attr($data['classe']) ?>">
  <?= $partial('partials/blocks', $blocs($segment['blocks'])) ?>
</div>
  <?php elseif (isset($sections[$segment['section']])) : ?>
    <?php if ($large && !in_array($segment['section'], $cadrees, true)) : ?>
<div class="wrap">
  <?= $partial($sections[$segment['section']], $page) ?>
</div>
    <?php else : ?>
  <?= $partial($sections[$segment['section']], $page) ?>
    <?php endif; ?>
  <?php endif; ?>
<?php endforeach; ?>
