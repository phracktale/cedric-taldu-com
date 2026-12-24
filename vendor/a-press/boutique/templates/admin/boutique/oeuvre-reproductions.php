<?php

/**
 * Formulaire d'une œuvre : bloc « Reproductions », ajouté par la boutique.
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

use APress\Core\I18n\Locale;
use APress\Core\Money;
use APress\Boutique\Domain\Shop\ProcessingMode;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
/** @var array<string, mixed>|null $oeuvre */
$oeuvre = is_array($data['oeuvre'] ?? null) ? $data['oeuvre'] : null;
/** @var array<string, string> $saisie */
$saisie = is_array($data['saisie'] ?? null) ? $data['saisie'] : [];
// Tirages sans rétractation (2026-10-28) : la saisie renvoyée prime sur l'œuvre enregistrée.
$sansRetractation = $saisie !== []
    ? isset($saisie['tirages_sans_retractation'])
    : ($oeuvre['prints_no_withdrawal'] ?? false) === true;
?>
        <?php // 2026-10-29 : les reproductions ont leur bloc ; le lien du bas de page passait inaperçu. ?>
        <fieldset>
            <legend>Reproductions</legend>

            <?php if ($oeuvre === null) : ?>
            <p class="aide">Enregistrez l’œuvre pour lui proposer des tirages.</p>
            <?php else : ?>
                <?php
                /** @var list<array<string, mixed>> $tirages */
                $tirages = is_array($data['tirages'] ?? null) ? $data['tirages'] : [];
                $tiragesUrl = $base . '/admin/oeuvres/' . $oeuvre['id'] . '/reproductions';
                ?>
                <?php if ($tirages === []) : ?>
            <p class="aide" data-tirages>
                Aucun tirage n’est proposé pour cette œuvre : la case ci-dessous ne s’affiche aux clients
                qu’une fois des tirages créés et publiés.
            </p>
                <?php endif; ?>
                <?php foreach ($tirages as $produit) : ?>
                    <?php
                    $fineArt = ($produit['processing_mode'] ?? '') === ProcessingMode::PrintOnDemand->value;
                    $formats = [];
                    foreach ((array) $produit['variants'] as $variante) {
                        if (($variante['is_active'] ?? false) === true) {
                            $formats[] = $variante['size_label'] . ' ('
                                . money(Money::fromCents((int) $variante['price_cents']), Locale::Fr) . ')';
                        }
                    }
                    ?>
            <p class="aide" data-tirages><?= e($fineArt ? 'Tirages Fine Art' : 'Édition limitée') ?> :
                <?= e($formats === [] ? 'aucun format' : implode(', ', $formats)) ?>
                    <?php if (($produit['is_published'] ?? false) !== true) : ?>
                — <strong><?= e($fineArt ? 'non publiés' : 'non publiée') ?></strong>, invisible sur la page publique de l’œuvre.
                    <?php elseif ($fineArt && ($data['impression'] ?? true) !== true) : ?>
                — <strong>hors vente</strong> : aucun imprimeur à la demande n’est activé.
                    <?php endif; ?>
            </p>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php // 2026-10-28 : tirages transmis par API au prestataire, imprimés pour le client. ?>
            <p class="champ champ-inline">
                <input type="checkbox" id="tirages_sans_retractation" name="tirages_sans_retractation" value="1"
                    <?php if ($sansRetractation) : ?>checked<?php endif; ?>>
                <label for="tirages_sans_retractation">Tirages imprimés à la demande par le prestataire :
                    sans droit de rétractation</label>
            </p>
            <p class="champ-aide">
                Concerne les tirages Fine Art transmis par API au prestataire, pas les éditions limitées
                préparées à l’atelier. Le client en est averti sur la fiche de l’œuvre, avant le paiement
                et dans la confirmation de commande.
            </p>

            <?php if ($oeuvre !== null) : ?>
            <p class="actions">
                <a class="bouton bouton--secondaire" href="<?= attr($base . '/admin/oeuvres/' . $oeuvre['id'] . '/reproductions') ?>">Gérer les reproductions de cette œuvre</a>
            </p>
            <p class="champ-aide">Formats, prix et publication des tirages de l’œuvre.</p>
            <?php endif; ?>
        </fieldset>
