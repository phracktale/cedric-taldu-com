<?php

/**
 * Fiche média : qualité d'impression pour chaque format de Paramètres › Impression.
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
/** @var list<array{name: string, widthMm: int, heightMm: int, dpi: int, verdict: string, requiredPx: array{0: int, 1: int}}> $impression */
$impression = is_array($data['impression'] ?? null) ? $data['impression'] : [];
$cm = static fn (int $mm): string => rtrim(rtrim(number_format($mm / 10, 1, ',', ''), '0'), ',');
$verdicts = ['optimal' => 'Optimal', 'acceptable' => 'Acceptable', 'insuffisant' => 'Insuffisant'];
$insuffisants = array_values(array_filter($impression, static fn (array $q): bool => $q['verdict'] === 'insuffisant'));
?>
<section>
    <h2>Impression</h2>
    <?php if ($impression === []) : ?>
    <p class="aide">
        Aucun format d’impression n’est défini : indiquez les formats visés dans
        <a href="<?= attr($base . '/admin/impression') ?>">Paramètres › Impression</a>.
    </p>
    <?php else : ?>
        <?php foreach ($insuffisants as $format) : ?>
    <p class="erreur" role="alert">Trop petite pour imprimer en <?= e($format['name']) ?> cm : <?= e($format['requiredPx'][0] . ' × ' . $format['requiredPx'][1]) ?> px recommandés.</p>
        <?php endforeach; ?>
    <div class="tableau-defilant">
        <table class="tableau">
            <thead>
                <tr>
                    <th scope="col">Format</th>
                    <th scope="col">Résolution obtenue</th>
                    <th scope="col">Verdict</th>
                    <th scope="col">Dimension minimale recommandée</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($impression as $q) : ?>
                <tr>
                    <td><?= e($q['name'] . ' cm') ?></td>
                    <td><?= e($q['dpi'] . ' dpi') ?></td>
                    <td><span class="impression impression--<?= attr($q['verdict']) ?>"><?= e($verdicts[$q['verdict']] ?? $q['verdict']) ?></span></td>
                    <td><?= e($q['requiredPx'][0] . ' × ' . $q['requiredPx'][1] . ' px') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="champ-aide"><a href="<?= attr($base . '/admin/impression') ?>">Formats et seuils d’impression</a></p>
    <?php endif; ?>
</section>
