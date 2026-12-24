<?php

/**
 * Fiche média : tailles produites pour la fiche œuvre, point de rupture par
 * point de rupture (formats automatiques). Pour information.
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

use APress\Core\Media\ImageBreakpoints;

/** @var list<array{media: string|null, candidates: list<array{0: int, 1: string}>}> $tailles */
$tailles = is_array($data['tailles'] ?? null) ? $data['tailles'] : [];
// Libellés des points de rupture, du plus large au plus étroit (ordre de sources()).
$points = array_reverse(ImageBreakpoints::FICHE);
?>
<section>
    <h2>Tailles produites</h2>
    <p class="aide">Formats choisis automatiquement (WebP, JPEG de repli) ; chaque taille est affichée sans être redimensionnée.</p>
    <div class="tableau-defilant">
        <table class="tableau">
            <thead>
                <tr>
                    <th scope="col">Fiche œuvre</th>
                    <th scope="col">Largeur affichée</th>
                    <th scope="col">Fichiers</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tailles as $i => $source) : ?>
                    <?php [$min, $rem] = $points[$i] ?? [0, 0]; ?>
                <tr>
                    <td><?php if ($min > 0) : ?><?= e('écran ≥ ' . $min . 'rem') ?><?php else : ?><?= e('écran < ' . ($points[$i - 1][0] ?? 0) . 'rem') ?><?php endif; ?></td>
                    <td><?= e($rem . 'rem') ?></td>
                    <td><?= e(implode(', ', array_map(static fn (array $c): string => $c[0] . ' px (' . $c[1] . ')', $source['candidates']))) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
