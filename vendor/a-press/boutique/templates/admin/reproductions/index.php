<?php

/**
 * Reproductions d'une œuvre (04-back-office).
 *
 * L'artiste propose des tirages en choisissant, parmi les formats de l'imprimeur,
 * les tailles qu'il vend et leur prix. La référence, le cadrage, le libellé de
 * taille et le poids viennent de l'imprimeur : aucune saisie technique, aucun
 * titre. Sans imprimeur, restent les éditions limitées de l'atelier. Les variantes existantes se corrigent (prix, stock) ou se
 * suppriment ligne à ligne.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\I18n\Locale;
use APress\Core\Money;
use APress\Boutique\Domain\Shop\ProcessingMode;
use APress\Boutique\Domain\Shop\ProductKind;
use APress\Boutique\Domain\Shop\SaleNature;
use APress\Boutique\Service\Fulfillment\PrintOnDemand;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
$artworkId = is_int($data['artworkId'] ?? null) ? $data['artworkId'] : 0;
$artworkTitle = is_string($data['artworkTitle'] ?? null) ? $data['artworkTitle'] : '';
/** @var list<array<string, mixed>> $reproductions */
$reproductions = is_array($data['reproductions'] ?? null) ? $data['reproductions'] : [];

/** @var PrintOnDemand|null $imprimeur */
$imprimeur = $data['imprimeur'] ?? null;

$reproUrl = $base . '/admin/oeuvres/' . $artworkId . '/reproductions';

// Tailles déjà proposées (par référence d'impression), pour ne pas les reproposer.
$dejaProposes = [];
foreach ($reproductions as $repro) {
    foreach ($repro['variants'] as $variant) {
        if (is_string($variant['print_reference'] ?? null) && $variant['print_reference'] !== '') {
            $dejaProposes[$variant['print_reference']] = true;
        }
    }
}

$prixEuros = static fn (int $cents): string => sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
?>
<div class="admin-page">
    <p class="actions">
        <a class="bouton bouton--secondaire" href="<?= attr($base) ?>/admin/oeuvres/<?= attr($artworkId) ?>">
            ← Retour à l’œuvre
        </a>
    </p>

    <h1>Reproductions — <?= e($artworkTitle) ?></h1>

    <?php if ($imprimeur !== null) : ?>
    <section class="admin-bloc">
        <h2>Ajouter des tirages Fine Art</h2>
        <p class="aide">
            Impression à la demande, expédiée par l’imprimeur. Indiquez un prix TTC par
            taille pour la proposer ; laissez vide sinon.
        </p>

        <form method="post" action="<?= attr($reproUrl) ?>" class="formulaire">
            <input type="hidden" name="_token" value="<?= attr($jeton) ?>">

            <div class="grille-champs">
                <?php foreach ($imprimeur->formats() as $format) : ?>
                    <?php $ajoute = isset($dejaProposes[$format->reference]); ?>
                    <p class="champ">
                        <label for="<?= attr($format->field()) ?>">
                            <?= e($format->size) ?>
                            <span class="champ-aide"><?= e($format->reference) ?></span>
                        </label>
                        <?php if ($ajoute) : ?>
                            <input type="text" id="<?= attr($format->field()) ?>" value="Déjà proposé" disabled>
                        <?php else : ?>
                            <input type="text" id="<?= attr($format->field()) ?>" name="<?= attr($format->field()) ?>"
                                   inputmode="decimal" placeholder="prix TTC en euros">
                        <?php endif; ?>
                    </p>
                <?php endforeach; ?>
            </div>

            <p class="actions">
                <button type="submit" class="bouton">Ajouter les tirages</button>
            </p>
        </form>
    </section>
    <?php endif; ?>

    <section class="admin-bloc">
        <h2>Ajouter une édition limitée</h2>
        <p class="aide">
            Tirage numéroté, rehaussé et signé à l’atelier : imprimé chez votre
            imprimeur, il passe par l’atelier avant expédition (jamais envoyé en
            impression automatique).
        </p>

        <form method="post" action="<?= attr($reproUrl) ?>/edition-limitee" class="formulaire">
            <input type="hidden" name="_token" value="<?= attr($jeton) ?>">

            <div class="grille-champs">
                <p class="champ">
                    <label for="el_format">Format</label>
                    <input type="text" id="el_format" name="format" maxlength="60" required
                           placeholder="40 × 50 cm">
                </p>
                <p class="champ">
                    <label for="el_prix">Prix TTC (€)</label>
                    <input type="text" id="el_prix" name="prix" inputmode="decimal" required placeholder="250">
                </p>
                <p class="champ">
                    <label for="el_taille">Taille d’édition</label>
                    <input type="number" id="el_taille" name="taille_edition" min="1" required placeholder="30">
                    <span class="champ-aide">Nombre total d’exemplaires numérotés.</span>
                </p>
                <p class="champ">
                    <label for="el_poids">Poids (g)</label>
                    <input type="number" id="el_poids" name="poids" min="0" value="500">
                </p>
            </div>

            <p class="actions">
                <button type="submit" class="bouton bouton--secondaire">Créer l’édition limitée</button>
            </p>
        </form>
    </section>

    <?php if ($reproductions === []) : ?>
        <p class="aide">Aucun tirage pour cette œuvre. Ajoutez-en une taille ci-dessus.</p>
    <?php endif; ?>

    <?php foreach ($reproductions as $repro) : ?>
        <section class="admin-bloc">
            <div class="admin-bloc-tete">
                <h2>
                    <?= e((string) $repro['title']) ?>
                    <?php if ($repro['is_published']) : ?>
                        <span class="pastille pastille--publie">Publiée</span>
                    <?php else : ?>
                        <span class="pastille pastille--brouillon">Non publiée</span>
                    <?php endif; ?>
                </h2>
                <div class="actions">
                    <form method="post" action="<?= attr($base) ?>/admin/reproductions/<?= attr($repro['id']) ?>/publication">
                        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
                        <button type="submit" class="bouton bouton--secondaire">
                            <?= e($repro['is_published'] ? 'Dépublier' : 'Publier') ?>
                        </button>
                    </form>
                    <form method="post" action="<?= attr($base) ?>/admin/reproductions/<?= attr($repro['id']) ?>/suppression"
                          data-confirmation="Supprimer ce tirage et toutes ses tailles ?">
                        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
                        <button type="submit" class="lien-bouton">Supprimer le tirage</button>
                    </form>
                </div>
            </div>

            <?php
            $nature = SaleNature::fromProductKind(ProductKind::from((string) $repro['kind']));
            $circuit = ProcessingMode::from((string) $repro['processing_mode']);
            ?>
            <p class="admin-bloc-meta">
                <span class="pastille"><?= e($nature->label(Locale::Fr)) ?></span>
                <span class="pastille"><?= e($circuit->label(Locale::Fr) . ($circuit->isAutomated() && $imprimeur !== null ? ' (' . $imprimeur->name() . ')' : '')) ?></span>
                <?php if ($circuit->isAutomated() && $imprimeur === null) : ?>
                    <span class="pastille pastille--brouillon">Hors vente : aucun imprimeur activé</span>
                <?php endif; ?>
                <?php if ($repro['edition_size'] !== null) : ?>
                    <span class="admin-meta-edition">
                        <?= e((string) $repro['editions_sold']) ?> / <?= e((string) $repro['edition_size']) ?>
                        exemplaires vendus
                    </span>
                <?php endif; ?>
            </p>

            <?php if ($repro['variants'] === []) : ?>
                <p class="aide">Aucune taille. Ajoutez-en une ci-dessus.</p>
            <?php else : ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <th scope="col">Taille</th>
                        <?php if ($imprimeur !== null) : ?>
                        <th scope="col">SKU <?= e($imprimeur->name()) ?></th>
                        <?php endif; ?>
                        <th scope="col">Prix</th>
                        <th scope="col">Stock</th>
                        <th scope="col" class="colonne-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($repro['variants'] as $variant) : ?>
                        <tr>
                            <td>
                                <?= e((string) $variant['size_label']) ?>
                                <?php if ($variant['is_framed']) : ?> · encadré<?php endif; ?>
                            </td>
                            <?php if ($imprimeur !== null) : ?>
                            <td><code><?= e((string) ($variant['print_reference'] ?? '—')) ?></code></td>
                            <?php endif; ?>
                            <td><?= e(money(Money::fromCents((int) $variant['price_cents']), Locale::Fr)) ?></td>
                            <td><?= e((string) $variant['stock_qty']) ?></td>
                            <td class="colonne-actions">
                                <details>
                                    <summary class="lien-bouton">Modifier</summary>
                                    <form method="post" action="<?= attr($base) ?>/admin/variantes/<?= attr($variant['id']) ?>" data-autosave
                                          class="formulaire admin-variante-edition">
                                        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
                                        <div class="grille-champs">
                                            <p class="champ">
                                                <label>Taille
                                                    <input type="text" name="taille" required maxlength="60"
                                                           value="<?= attr($variant['size_label']) ?>">
                                                </label>
                                            </p>
                                            <p class="champ">
                                                <label>SKU boutique
                                                    <input type="text" name="sku" required maxlength="60"
                                                           value="<?= attr($variant['sku']) ?>">
                                                </label>
                                            </p>
                                            <p class="champ">
                                                <label>Prix (€)
                                                    <input type="text" name="prix" required inputmode="decimal"
                                                           value="<?= attr($prixEuros((int) $variant['price_cents'])) ?>">
                                                </label>
                                            </p>
                                            <p class="champ">
                                                <label>Stock
                                                    <input type="number" name="stock" min="0" required
                                                           value="<?= attr($variant['stock_qty']) ?>">
                                                </label>
                                            </p>
                                            <p class="champ">
                                                <label>Poids (g)
                                                    <input type="number" name="poids" min="0" required
                                                           value="<?= attr($variant['weight_grams']) ?>">
                                                </label>
                                            </p>
                                            <?php if ($imprimeur !== null) : ?>
                                            <p class="champ">
                                                <label>SKU <?= e($imprimeur->name()) ?>
                                                    <input type="text" name="reference_impression" maxlength="60" list="references-impression"
                                                           value="<?= attr($variant['print_reference'] ?? '') ?>">
                                                </label>
                                            </p>
                                            <p class="champ">
                                                <label>Cadrage
                                                    <select name="cadrage">
                                                        <?php foreach ($imprimeur->sizings() as $valeur => $libelle) : ?>
                                                        <option value="<?= attr($valeur) ?>"<?php if ($variant['print_sizing'] === $valeur) : ?> selected<?php endif; ?>><?= e($libelle) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </label>
                                            </p>
                                            <?php endif; ?>
                                        </div>
                                        <p class="actions">
                                            <button type="submit" class="bouton">Enregistrer</button>
                                        </p>
                                    </form>
                                    <form method="post"
                                          action="<?= attr($base) ?>/admin/variantes/<?= attr($variant['id']) ?>/suppression"
                                          data-confirmation="Supprimer cette taille ?">
                                        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
                                        <button type="submit" class="lien-bouton">Supprimer la taille</button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

    <?php if ($imprimeur !== null) : ?>
        <?php // Références de l'imprimeur, suggérées à l'édition d'une variante. ?>
    <datalist id="references-impression">
        <?php foreach ($imprimeur->formats() as $format) : ?>
            <option value="<?= attr($format->reference) ?>"></option>
        <?php endforeach; ?>
    </datalist>
    <?php endif; ?>
</div>
