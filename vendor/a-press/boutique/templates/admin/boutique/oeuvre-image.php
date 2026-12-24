<?php

/**
 * Formulaire d'une œuvre : l'image principale sert aussi à l'impression.
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
/** @var array<string, mixed>|null $oeuvre */
$oeuvre = is_array($data['oeuvre'] ?? null) ? $data['oeuvre'] : null;
?>
            <p class="champ-aide">
                Déposez l’image principale en haute définition : elle sert aussi à l’impression des
                reproductions, envoyée intacte à l’imprimeur (jamais publique). La fiche média indique
                la qualité obtenue pour chaque format de
                <a href="<?= attr($base . '/admin/impression') ?>">Paramètres › Impression</a>.
                <?php if (is_string($oeuvre['print_asset_path'] ?? null) && $oeuvre['print_asset_path'] !== '') : ?>
                <strong>Un fichier d’impression déposé auparavant reste utilisé</strong> à la place.
                <?php endif; ?>
            </p>
