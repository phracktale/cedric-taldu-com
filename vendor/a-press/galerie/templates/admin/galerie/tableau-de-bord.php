<?php

/**
 * Encart « Galerie » du tableau de bord.
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
/** @var array<string, int> $compteurs */
$compteurs = is_array($data['compteurs'] ?? null) ? $data['compteurs'] : [];
?>
<div class="cartes">
    <a class="carte postbox" href="<?= attr($base . '/admin/galeries') ?>">
        <strong>Galeries</strong>
        <span><?= e($compteurs['categories'] ?? 0) ?>, dont <?= e($compteurs['categories_published'] ?? 0) ?> publiée(s)</span>
    </a>
    <a class="carte postbox" href="<?= attr($base . '/admin/oeuvres') ?>">
        <strong>Œuvres</strong>
        <span><?= e($compteurs['artworks'] ?? 0) ?>, dont <?= e($compteurs['artworks_published'] ?? 0) ?> publiée(s) et <?= e($compteurs['artworks_draft'] ?? 0) ?> en brouillon</span>
    </a>
</div>
