<?php

/**
 * Creation et modification d'une œuvre.
 *
 * Les blocs suivent 04-back-office §5 : Identification, Contenu (par langue),
 * Caracteristiques, Commerce, Medias, Publication, SEO. L'ordre n'est pas
 * cosmetique — il suit celui dans lequel l'artiste connait les informations
 * quand il rentre de l'atelier.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use App\Domain\Catalog\ArtworkStatus;
use APress\Core\I18n\Locale;
use APress\Core\Money;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';

/** @var array<string, mixed>|null $oeuvre */
$oeuvre = is_array($data['oeuvre'] ?? null) ? $data['oeuvre'] : null;

/** @var array<string, string> $saisie */
$saisie = is_array($data['saisie'] ?? null) ? $data['saisie'] : [];
/** @var array<string, string> $erreurs erreurs par champ */
$erreurs = is_array($data['erreurs'] ?? null) ? $data['erreurs'] : [];
// Technique (2026-10-26) : liste de l'atelier, ou texte libre (« autre »). Un
// ancien libellé, en français comme en anglais, présélectionne sa technique.
$techniqueEnregistree = is_string($oeuvre['technique'] ?? null) ? $oeuvre['technique'] : '';
$techniqueConnue = App\Domain\Catalog\Technique::resolve($techniqueEnregistree);
if (is_string($saisie['technique'] ?? null)) {
    $techniqueChoisie = $saisie['technique'];
    $techniqueAutre = is_string($saisie['technique_autre'] ?? null) ? $saisie['technique_autre'] : '';
} else {
    $techniqueChoisie = $techniqueConnue?->value ?? ($techniqueEnregistree === '' ? '' : 'autre');
    $techniqueAutre = $techniqueConnue === null ? $techniqueEnregistree : '';
}
// Stock (2026-10-27) : la saisie renvoyée prime sur l'œuvre enregistrée.
$stockMode = is_string($saisie['stock_mode'] ?? null)
    ? $saisie['stock_mode']
    : (is_string($oeuvre['stock_mode'] ?? null) ? $oeuvre['stock_mode'] : 'original');
$stockQte = is_string($saisie['stock_qty'] ?? null)
    ? $saisie['stock_qty']
    : (is_int($oeuvre['stock_qty'] ?? null) ? (string) $oeuvre['stock_qty'] : '');
// Port sur devis (2026-10-26) : la saisie renvoyée prime sur l'œuvre enregistrée.
$surDevis = $saisie !== []
    ? isset($saisie['port_sur_devis'])
    : ($oeuvre['shipping_on_quote'] ?? false) === true;
// Tirages sans rétractation (2026-10-28) : même priorité de la saisie renvoyée.
$sansRetractation = $saisie !== []
    ? isset($saisie['tirages_sans_retractation'])
    : ($oeuvre['prints_no_withdrawal'] ?? false) === true;

/** @var list<array<string, mixed>> $rubriques */
$rubriques = is_array($data['rubriques'] ?? null) ? $data['rubriques'] : [];

/** @var list<array<string, mixed>> $series */
$series = is_array($data['series'] ?? null) ? $data['series'] : [];

$action = $oeuvre === null
    ? $base . '/admin/oeuvres'
    : $base . '/admin/oeuvres/' . $oeuvre['id'];

/** Valeur d'un champ simple : la saisie refusee prime sur la valeur en base. */
$champ = static function (string $nom, string $colonne = '') use ($saisie, $oeuvre): string {
    if (is_string($saisie[$nom] ?? null)) {
        return $saisie[$nom];
    }

    $cle = $colonne === '' ? $nom : $colonne;
    $valeur = $oeuvre[$cle] ?? null;

    return is_scalar($valeur) ? (string) $valeur : '';
};

/** Valeur d'un champ traduisible. */
$traduit = static function (string $nom, string $langue, string $colonne) use ($saisie, $oeuvre): string {
    if (is_string($saisie[$nom . '_' . $langue] ?? null)) {
        return $saisie[$nom . '_' . $langue];
    }

    $traduction = $oeuvre['translations'][$langue] ?? [];

    return is_array($traduction) && is_string($traduction[$colonne] ?? null) ? $traduction[$colonne] : '';
};

/** Le prix est reaffiche EN EUROS, comme il a ete saisi. */
$prix = static function () use ($saisie, $oeuvre): string {
    if (is_string($saisie['prix'] ?? null)) {
        return $saisie['prix'];
    }

    $cents = $oeuvre['price_cents'] ?? null;

    return is_int($cents) ? number_format($cents / 100, 2, '.', '') : '';
};

$langues = ['fr' => 'Français', 'en' => 'English'];

?>
<div class="admin-page">
    <h1><?= e($data['titre'] ?? '') ?></h1>

    <?php if (is_string($data['erreur'] ?? null)) : ?>
    <p class="erreur" role="alert"><?= e($data['erreur']) ?></p>
    <?php endif; ?>

    <?php if (is_string($data['apercu'] ?? null)) : ?>
    <p class="aide">
        <a href="<?= attr($data['apercu']) ?>">Aperçu de la fiche publique</a> —
        lien signé, valable 24 heures, y compris si l’œuvre n’est pas publiée.
    </p>
    <?php endif; ?>

    <form method="post" action="<?= attr($action) ?>" data-autosave<?php if ($oeuvre === null) : ?>="creation"<?php endif; ?> class="formulaire" data-surveiller
          enctype="multipart/form-data">
        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">

        <fieldset>
            <legend>Identification</legend>

            <div class="grille-champs">
                <p class="champ">
                    <label for="reference">Référence d’atelier (obligatoire)</label>
                    <input type="text" id="reference" name="reference"
                           value="<?= attr($champ('reference')) ?>" maxlength="40" required>
                </p>

                <p class="champ">
                    <label for="annee">Année</label>
                    <input type="number" id="annee" name="annee" min="1900" max="2200"
                           value="<?= attr($champ('annee', 'year')) ?>">
                </p>
            </div>

            <div class="grille-champs">
                <p class="champ">
                    <label for="rubrique">Galerie (obligatoire)</label>
                    <select id="rubrique" name="rubrique" required>
                        <option value="">Choisir…</option>
                        <?php foreach ($rubriques as $rubrique) : ?>
                        <option value="<?= attr($rubrique['id']) ?>"
                            <?php if ((string) $champ('rubrique', 'category_id') === (string) $rubrique['id']) : ?>selected<?php endif; ?>
                        ><?= e($rubrique['translations']['fr']['title'] ?? 'Sans titre') ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p class="champ">
                    <label for="serie">Série</label>
                    <select id="serie" name="serie">
                        <option value="">Sans série</option>
                        <?php foreach ($rubriques as $rubrique) : ?>
                            <?php $seriesDeLaGalerie = array_filter($series, static fn (array $s): bool => (int) $s['category_id'] === (int) $rubrique['id']); ?>
                            <?php if ($seriesDeLaGalerie !== []) : ?>
                        <optgroup label="<?= attr($rubrique['translations']['fr']['title'] ?? 'Sans titre') ?>" data-galerie="<?= attr($rubrique['id']) ?>">
                                <?php foreach ($seriesDeLaGalerie as $serie) : ?>
                            <option value="<?= attr($serie['id']) ?>"
                                <?php if ((string) $champ('serie', 'series_id') === (string) $serie['id']) : ?>selected<?php endif; ?>
                            ><?= e($serie['translations']['fr']['title'] ?? 'Sans titre') ?></option>
                                <?php endforeach; ?>
                        </optgroup>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <span class="champ-aide">Séries de la galerie choisie. Elles se créent depuis la galerie.</span>
                </p>
            </div>
        </fieldset>

        <div data-onglets-langue>
        <?php foreach ($langues as $langue => $libelle) : ?>
            <section class="panneau-langue" data-langue="<?= attr($langue) ?>" data-libelle="<?= attr($libelle) ?>">
                <fieldset>
                    <legend>Contenu — <?= e($libelle) ?></legend>

                    <p class="champ">
                        <label for="titre_<?= attr($langue) ?>">Titre<?php if ($langue === 'fr') : ?> (obligatoire)<?php endif; ?></label>
                        <input type="text" id="titre_<?= attr($langue) ?>" name="titre_<?= attr($langue) ?>"
                               value="<?= attr($traduit('titre', $langue, 'title')) ?>" maxlength="200">
                    </p>

                    <p class="champ">
                        <label for="slug_<?= attr($langue) ?>">Identifiant d’URL</label>
                        <input type="text" id="slug_<?= attr($langue) ?>" name="slug_<?= attr($langue) ?>"
                               value="<?= attr($traduit('slug', $langue, 'slug')) ?>" maxlength="190"
                               data-slug-depuis="titre_<?= attr($langue) ?>">
                    </p>

                    <p class="champ">
                        <label for="surtitre_<?= attr($langue) ?>">Surtitre</label>
                        <input type="text" id="surtitre_<?= attr($langue) ?>" name="surtitre_<?= attr($langue) ?>"
                               value="<?= attr($traduit('surtitre', $langue, 'eyebrow')) ?>" maxlength="160">
                    </p>

                    <p class="champ">
                        <label for="description_<?= attr($langue) ?>">Description</label>
                        <textarea id="description_<?= attr($langue) ?>"
                                  name="description_<?= attr($langue) ?>"><?= e($traduit('description', $langue, 'description')) ?></textarea>
                    </p>

                    <p class="champ">
                        <label for="detail_<?= attr($langue) ?>">Détail</label>
                        <textarea id="detail_<?= attr($langue) ?>"
                                  name="detail_<?= attr($langue) ?>"><?= e($traduit('detail', $langue, 'detail')) ?></textarea>
                    </p>

                    <div class="grille-champs">
                        <p class="champ">
                            <label for="meta_titre_<?= attr($langue) ?>">Titre pour les moteurs</label>
                            <input type="text" id="meta_titre_<?= attr($langue) ?>"
                                   name="meta_titre_<?= attr($langue) ?>"
                                   value="<?= attr($traduit('meta_titre', $langue, 'meta_title')) ?>" maxlength="180">
                        </p>

                        <p class="champ">
                            <label for="meta_description_<?= attr($langue) ?>">Description pour les moteurs</label>
                            <input type="text" id="meta_description_<?= attr($langue) ?>"
                                   name="meta_description_<?= attr($langue) ?>"
                                   value="<?= attr($traduit('meta_description', $langue, 'meta_description')) ?>"
                                   maxlength="300">
                        </p>
                    </div>
                </fieldset>
            </section>
        <?php endforeach; ?>
        </div>

        <fieldset>
            <legend>Caractéristiques</legend>

            <p class="champ">
                <label for="technique">Technique</label>
                <select id="technique" name="technique">
                    <option value="">—</option>
                    <?php foreach (App\Domain\Catalog\Technique::cases() as $technique) : ?>
                    <option value="<?= attr($technique->value) ?>"<?php if ($technique->value === $techniqueChoisie) : ?> selected<?php endif; ?>><?= e($technique->label(APress\Core\I18n\Locale::Fr)) ?></option>
                    <?php endforeach; ?>
                    <option value="autre"<?php if ($techniqueChoisie === 'autre') : ?> selected<?php endif; ?>>Autre technique…</option>
                </select>
                <span class="champ-aide">Traduite sur la page anglaise. Une autre technique s’affiche telle que saisie, dans les deux langues.</span>
            </p>
            <?php // Montré seulement pour « Autre technique… » (admin.js). ?>
            <p class="champ" data-technique-autre>
                <label for="technique_autre">Autre technique</label>
                <input type="text" id="technique_autre" name="technique_autre" maxlength="160"
                       value="<?= attr($techniqueAutre) ?>">
            </p>

            <div class="grille-champs">
                <p class="champ">
                    <label for="largeur">Largeur (mm)</label>
                    <input type="number" id="largeur" name="largeur" min="1"
                           value="<?= attr($champ('largeur', 'width_mm')) ?>">
                </p>

                <p class="champ">
                    <label for="hauteur">Hauteur (mm)</label>
                    <input type="number" id="hauteur" name="hauteur" min="1"
                           value="<?= attr($champ('hauteur', 'height_mm')) ?>">
                </p>

                <p class="champ">
                    <label for="profondeur">Profondeur (mm)</label>
                    <input type="number" id="profondeur" name="profondeur" min="1"
                           value="<?= attr($champ('profondeur', 'depth_mm')) ?>">
                    <span class="champ-aide">Épaisseur du châssis ou du cadre.</span>
                </p>

                <?php // Masqué quand le port est sur devis (admin.js) ; obligatoire sinon, pour une œuvre en vente. ?>
                <p class="champ" data-poids>
                    <label for="poids">Poids emballé (g)</label>
                    <input type="number" id="poids" name="poids" min="1"
                           value="<?= attr($champ('poids', 'weight_grams')) ?>"<?php if (isset($erreurs['poids'])) : ?> aria-invalid="true"<?php endif; ?>>
                    <?php if (isset($erreurs['poids'])) : ?>
                    <span class="champ-erreur" role="alert"><?= e($erreurs['poids']) ?></span>
                    <?php endif; ?>
                    <span class="champ-aide">Sert au calcul des frais de port.</span>
                </p>
            </div>

            <?php // 2026-10-27 : stock — pièce originale (unique), exemplaires décomptés, ou illimité. ?>
            <div class="grille-champs">
                <p class="champ">
                    <label for="stock_mode">Stock</label>
                    <select id="stock_mode" name="stock_mode">
                        <?php foreach (App\Domain\Catalog\StockMode::cases() as $mode) : ?>
                        <option value="<?= attr($mode->value) ?>"<?php if ($mode->value === $stockMode) : ?> selected<?php endif; ?>><?= e($mode->adminLabel()) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="champ-aide">Pièce originale : unique, vendue une fois. Quantité : exemplaires décomptés à chaque vente. Illimité : toujours en vente.</span>
                </p>
                <?php // Montré seulement pour « Quantité en stock » (admin.js). ?>
                <p class="champ" data-stock-quantite>
                    <label for="stock_qty">Exemplaires en stock</label>
                    <input type="number" id="stock_qty" name="stock_qty" min="0"
                           value="<?= attr($stockQte) ?>"<?php if (isset($erreurs['stock_qty'])) : ?> aria-invalid="true"<?php endif; ?>>
                    <?php if (isset($erreurs['stock_qty'])) : ?>
                    <span class="champ-erreur" role="alert"><?= e($erreurs['stock_qty']) ?></span>
                    <?php endif; ?>
                </p>
            </div>

            <?php // 2026-10-26 : port établi sur devis, choisi expressément ; le poids n'est alors pas demandé. ?>
            <p class="champ champ-inline">
                <input type="checkbox" id="port_sur_devis" name="port_sur_devis" value="1" data-port-sur-devis
                    <?php if ($surDevis) : ?>checked<?php endif; ?>>
                <label for="port_sur_devis">Port sur devis</label>
            </p>
            <p class="champ-aide">
                Le port n’est pas calculé : l’acheteur est invité à écrire pour obtenir un devis,
                et le paiement en ligne n’est pas proposé. Le poids n’est alors pas demandé.
            </p>

            <?php // Revue du 2026-09-24 : pas d'expédition automatique d'une œuvre hors gabarit. ?>
            <p class="champ champ-inline">
                <input type="checkbox" id="hors_gabarit" name="hors_gabarit" value="1"
                    <?php if (($oeuvre['is_oversized'] ?? false) === true || isset($saisie['hors_gabarit'])) : ?>checked<?php endif; ?>>
                <label for="hors_gabarit">Hors gabarit</label>
            </p>
            <p class="champ-aide">
                Trop grande ou trop lourde pour un colis : l’expédition et la remise en main propre
                sont désactivées, la livraison se fixe sur rendez-vous (téléphone ou visio).
            </p>

            <p class="champ champ-inline">
                <input type="checkbox" id="signee" name="signee" value="1"
                    <?php if (($oeuvre['is_signed'] ?? true) === true) : ?>checked<?php endif; ?>>
                <label for="signee">Signée</label>
            </p>
        </fieldset>

        <fieldset>
            <legend>Commerce</legend>

            <div class="grille-champs">
                <p class="champ">
                    <label for="prix">Prix TTC (euros)</label>
                    <input type="text" id="prix" name="prix" inputmode="decimal"
                           value="<?= attr($prix()) ?>" placeholder="450,00">
                    <span class="champ-aide">Vide : l’œuvre n’est pas vendable en ligne.</span>
                </p>

                <p class="champ">
                    <label for="statut">Statut</label>
                    <select id="statut" name="statut">
                        <?php foreach (ArtworkStatus::cases() as $statut) : ?>
                        <option value="<?= attr($statut->value) ?>"
                            <?php if ($champ('statut', 'status') === $statut->value) : ?>selected<?php endif; ?>
                        ><?= e($statut->label(Locale::Fr)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="champ-aide">« Disponible » exige un prix.</span>
                </p>

                <p class="champ">
                    <label for="tva">Catégorie de TVA</label>
                    <select id="tva" name="tva">
                        <option value="original_artwork"
                            <?php if ($champ('tva', 'vat_category') !== 'standard_goods') : ?>selected<?php endif; ?>
                        >Œuvre originale — 5,5 %</option>
                        <option value="original_print"
                            <?php if ($champ('tva', 'vat_category') === 'original_print') : ?>selected<?php endif; ?>
                        >Estampe originale — 5,5 %</option>
                        <option value="standard_goods"
                            <?php if ($champ('tva', 'vat_category') === 'standard_goods') : ?>selected<?php endif; ?>
                        >Reproduction — 20 %</option>
                    </select>
                    <span class="champ-aide">
                        Un tirage giclée, même signé, numéroté et rehaussé, reste une reproduction
                        photomécanique au sens fiscal.
                    </span>
                </p>
            </div>

        </fieldset>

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
                    $fineArt = ($produit['processing_mode'] ?? '') === 'prodigi_auto';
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

        <fieldset>
            <legend>Média</legend>

            <p class="champ">
                <label for="image_principale_fichier">Téléverser une image principale</label>
                <input type="file" id="image_principale_fichier" name="image_principale_fichier"
                       accept="image/jpeg,image/png,image/webp">
                <span class="champ-aide">
                    JPEG, PNG ou WebP. L’image rejoint la médiathèque et devient l’image principale.
                </span>
            </p>
            <p class="champ">
                <label for="image_principale">ou identifiant d’une image existante</label>
                <input type="number" id="image_principale" name="image_principale" min="1"
                       value="<?= attr($champ('image_principale', 'primary_media_id')) ?>">
                <span class="champ-aide">
                    Le numéro affiché dans la <a href="<?= attr($base . '/admin/medias') ?>">médiathèque</a>.
                    Un fichier téléversé a la priorité. Sans image principale, l’œuvre ne peut pas être publiée.
                </span>
            </p>

            <p class="champ-aide">
                Déposez l’image principale en haute définition : elle sert aussi à l’impression des
                reproductions, envoyée intacte à l’imprimeur (jamais publique). La fiche média indique
                la qualité obtenue pour chaque format de
                <a href="<?= attr($base . '/admin/impression') ?>">Paramètres › Impression</a>.
                <?php if (is_string($oeuvre['print_asset_path'] ?? null) && $oeuvre['print_asset_path'] !== '') : ?>
                <strong>Un fichier d’impression déposé auparavant reste utilisé</strong> à la place.
                <?php endif; ?>
            </p>
        </fieldset>

        <p class="actions">
            <button type="submit" class="bouton">Enregistrer</button>
            <a class="bouton bouton--secondaire" href="<?= attr($base . '/admin/oeuvres') ?>">Retour à la liste</a>
        </p>
    </form>

    <?php if ($oeuvre !== null) : ?>
    <div class="actions">
        <form method="post" action="<?= attr($base . '/admin/oeuvres/' . $oeuvre['id'] . '/publication') ?>">
            <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
            <button type="submit" class="bouton bouton--secondaire">
                <?php if ($oeuvre['is_published'] === true) : ?>Dépublier<?php else : ?>Publier<?php endif; ?>
            </button>
        </form>

        <form method="post" action="<?= attr($base . '/admin/oeuvres/' . $oeuvre['id'] . '/suppression') ?>"
              data-confirmation="Supprimer définitivement cette œuvre ?">
            <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
            <button type="submit" class="lien-bouton">Supprimer</button>
        </form>
    </div>
    <?php endif; ?>
</div>
