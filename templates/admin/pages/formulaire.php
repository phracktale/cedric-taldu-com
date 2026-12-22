<?php

/**
 * Fiche d'une page (04-back-office §9, spec 12) : textes, composition,
 * référencement, rangement. L'adresse d'une page à code fixe n'est pas éditable :
 * sa route en dépend. Le type et la template se changent à part, en bas.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 */

declare(strict_types=1);

use App\Domain\Editorial\HomeBlock;
use App\Domain\Editorial\HomeSectionForm;
use App\Domain\Editorial\PageRole;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';

/** @var array<string, mixed> $page */
$page = is_array($data['page'] ?? null) ? $data['page'] : [];

/** @var array<string, string> $saisie */
$saisie = is_array($data['saisie'] ?? null) ? $data['saisie'] : [];

$action = $base . '/admin/pages/' . ($page['id'] ?? '');

$valeur = static function (string $champ, string $langue, string $colonne) use ($saisie, $page): string {
    $poste = $saisie[$champ . '_' . $langue] ?? null;

    if (is_string($poste)) {
        return $poste;
    }

    $traduction = $page['translations'][$langue] ?? [];

    return is_array($traduction) && is_string($traduction[$colonne] ?? null) ? $traduction[$colonne] : '';
};

/** @var array<string, string> $compositions */
$compositions = $data['compositions'];
$libre = $page['code'] === null;
/** @var PageRole $role */
$role = $data['role'];
$actu = $role === PageRole::Article;
$datePublication = is_string($saisie['date_publication'] ?? null) ? $saisie['date_publication'] : $data['datePublication'];
$choix = static fn (string $champ, string $colonne): string
    => is_string($saisie[$champ] ?? null) ? $saisie[$champ] : (string) ($page[$colonne] ?? '');

$langues = ['fr' => 'Français', 'en' => 'English'];
?>
<div class="admin-page">
    <p class="fil"><a href="<?= attr($base) ?>/admin/pages">Pages</a></p>
    <h1><?= e($data['titre'] ?? '') ?></h1>

    <?php if (is_string($data['erreur'] ?? null)) : ?>
    <p class="erreur" role="alert"><?= e($data['erreur']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= attr($action) ?>" data-autosave class="formulaire" data-surveiller
          enctype="multipart/form-data">
        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">

        <?php if ($role === PageRole::Home) : ?>
        <?php // Blocs au contenu unique (spec 12, lot T5) : chacun a son écran. ?>
        <fieldset id="contenu-des-blocs">
            <legend>Contenu des blocs de l’accueil</legend>
            <p class="aide">La composition, plus bas, règle leur ordre et leur présence ; leurs textes et leurs images se règlent ici.</p>
            <ul>
                <?php foreach (HomeBlock::LABELS as $section => $libelle) : ?>
                    <?php if (HomeSectionForm::isEditable($section)) : ?>
                <li><a href="<?= attr($base . '/admin/accueil/' . $section) ?>"><?= e($libelle) ?></a></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </fieldset>
        <?php endif; ?>

        <?php if ($data['contact'] !== null) : ?>
        <?php $coordonnee = static fn (string $champ, string $enPlace): string => is_string($saisie[$champ] ?? null) ? $saisie[$champ] : $enPlace; ?>
        <fieldset>
            <legend>Coordonnées</legend>
            <p class="aide">
                Affichées à côté du formulaire ; laissées vides, le formulaire reste seul. La carte se règle dans
                <a href="<?= attr($base . '/admin/carte') ?>">Modules › Carte interactive</a>.
            </p>
            <p class="champ">
                <label for="adresse">Adresse (une ligne par ligne d’adresse)</label>
                <textarea id="adresse" name="adresse" rows="3" maxlength="400"><?= e($coordonnee('adresse', $data['contact']->address)) ?></textarea>
            </p>
            <div class="grille-champs">
                <p class="champ">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone" value="<?= attr($coordonnee('telephone', $data['contact']->phone)) ?>" maxlength="40">
                </p>
                <p class="champ">
                    <label for="email">E-mail affiché</label>
                    <input type="email" id="email" name="email" value="<?= attr($coordonnee('email', $data['contact']->email)) ?>" maxlength="190">
                </p>
            </div>
        </fieldset>
        <?php endif; ?>

        <?php /* Document PDF (retour client du 2026-09-29). EN TÊTE de fiche depuis le
                 compte rendu du 2026-10-12 : tout en bas, sous les deux langues, les
                 blocs et la couverture, le champ n'avait pas été trouvé. L'ancre
                 #document-pdf est visée depuis la médiathèque. */ ?>
        <fieldset id="document-pdf">
            <legend>Document PDF à télécharger</legend>
            <?php $adresseDocument = $url->route('page.document', ['code' => $data['documentCode']]); ?>
            <?php if (is_string($page['attachment_path'] ?? null)) : ?>
            <p class="champ">
                Document en ligne : <a href="<?= attr($adresseDocument) ?>" target="_blank" rel="noopener"><?= e($adresseDocument) ?></a>
                <span class="champ-aide">Cette adresse ne change pas quand le PDF est remplacé : un bouton peut la viser.
                Un bouton « Télécharger » s’affiche aussi sur la page (section « Document PDF » de la composition).</span>
            </p>
            <p class="champ"><label class="case"><input type="checkbox" name="document_retirer" value="1"> Retirer le document</label></p>
            <?php endif; ?>
            <p class="champ">
                <label for="document"><?php if (is_string($page['attachment_path'] ?? null)) : ?>Remplacer le PDF<?php else : ?>Déposer un PDF<?php endif; ?></label>
                <input type="file" id="document" name="document" accept="application/pdf">
                <span class="champ-aide">
                    PDF de 20 Mo au plus — par exemple le livret de l’atelier. Une fois la page enregistrée,
                    un bouton « Télécharger » s’affiche sur la page publique.
                </span>
            </p>
        </fieldset>

        <div data-onglets-langue>
        <?php foreach ($langues as $langue => $libelle) : ?>
            <section class="panneau-langue" data-langue="<?= attr($langue) ?>" data-libelle="<?= attr($libelle) ?>">
                <fieldset>
                    <legend><?= e($libelle) ?></legend>

                    <p class="champ">
                        <label for="titre_<?= attr($langue) ?>">Titre<?php if ($langue === 'fr') : ?> (obligatoire)<?php endif; ?></label>
                        <input type="text" id="titre_<?= attr($langue) ?>" name="titre_<?= attr($langue) ?>"
                               value="<?= attr($valeur('titre', $langue, 'title')) ?>" maxlength="220">
                    </p>

                    <?php if ($libre) : ?>
                    <p class="champ">
                        <label for="slug_<?= attr($langue) ?>">Adresse</label>
                        <input type="text" id="slug_<?= attr($langue) ?>" name="slug_<?= attr($langue) ?>"
                               value="<?= attr($valeur('slug', $langue, 'slug')) ?>" maxlength="190" pattern="[a-z0-9]+(-[a-z0-9]+)*">
                        <span class="champ-aide">
                            <?= e($url->route($role->routeName(null), ['locale' => $langue, 'slug' => 'adresse'])) ?> — lettres minuscules,
                            chiffres et tirets. L’ancienne adresse redirige vers la nouvelle.
                        </span>
                    </p>
                    <?php endif; ?>

                    <?php if ($actu) : ?>
                    <p class="champ">
                        <label for="extrait_<?= attr($langue) ?>">Extrait</label>
                        <textarea id="extrait_<?= attr($langue) ?>" name="extrait_<?= attr($langue) ?>"
                                  maxlength="400" rows="3"><?= e($valeur('extrait', $langue, 'excerpt')) ?></textarea>
                        <span class="champ-aide">Résumé affiché dans la liste des actus. Texte simple.</span>
                    </p>
                    <?php endif; ?>

                    <p class="champ">
                        <label for="corps_<?= attr($langue) ?>">Contenu</label>
                        <textarea id="corps_<?= attr($langue) ?>" name="corps_<?= attr($langue) ?>"
                                  rows="16"><?= e($valeur('corps', $langue, 'body')) ?></textarea>
                        <span class="champ-aide">
                            Titres &lt;h2&gt;/&lt;h3&gt;, &lt;p&gt;, &lt;strong&gt;, &lt;em&gt;, listes, citations, liens,
                            images. Tout le reste est retiré à l’enregistrement. S’affiche à la place de la section
                            « Contenu » de la composition.
                        </span>
                    </p>

                    <p class="champ">
                        <label for="blocs_<?= attr($langue) ?>">Composition</label>
                        <?= $partial('admin/composition/editeur', [
                            'id' => 'blocs_' . $langue,
                            'nom' => 'blocs_' . $langue,
                            'valeur' => $compositions[$langue],
                            'blocs' => $data['blockTypes'],
                            'medias' => $base . '/admin/medias/choix',
                            'sections' => $data['sections'],
                            'bibliotheque' => $data['bibliotheque'],
                        ]) ?>
                        <span class="champ-aide">
                            Les sections montrent les champs de cette page ; blocs et structures se posent autour, ou
                            dans une colonne. Sans JavaScript, ce champ contient le JSON de la composition.
                        </span>
                    </p>

                    <div class="grille-champs">
                        <p class="champ">
                            <label for="meta_titre_<?= attr($langue) ?>">Titre pour les moteurs</label>
                            <input type="text" id="meta_titre_<?= attr($langue) ?>" name="meta_titre_<?= attr($langue) ?>"
                                   value="<?= attr($valeur('meta_titre', $langue, 'meta_title')) ?>" maxlength="180">
                        </p>

                        <p class="champ">
                            <label for="meta_description_<?= attr($langue) ?>">Description pour les moteurs</label>
                            <input type="text" id="meta_description_<?= attr($langue) ?>"
                                   name="meta_description_<?= attr($langue) ?>"
                                   value="<?= attr($valeur('meta_description', $langue, 'meta_description')) ?>"
                                   maxlength="300">
                        </p>
                    </div>
                </fieldset>
            </section>
        <?php endforeach; ?>
        </div>

        <?php if ($actu) : ?>
        <?= $partial('admin/partials/page-exposition', ['page' => $page, 'saisie' => $saisie]) ?>
        <?php endif; ?>

        <fieldset>
            <legend>Couverture</legend>
            <p class="champ">
                <label for="couverture_fichier">Téléverser une image</label>
                <input type="file" id="couverture_fichier" name="couverture_fichier"
                       accept="image/jpeg,image/png,image/webp">
                <span class="champ-aide">
                    JPEG, PNG ou WebP. L’image rejoint la médiathèque et devient la couverture.
                </span>
            </p>
            <p class="champ">
                <label for="couverture">ou identifiant d’une image existante</label>
                <input type="number" id="couverture" name="couverture" min="1"
                       value="<?= attr($page['cover_media_id'] ?? '') ?>">
                <span class="champ-aide">
                    Le numéro affiché dans la <a href="<?= attr($base . '/admin/medias') ?>">médiathèque</a>.
                    Un fichier téléversé a la priorité.
                </span>
            </p>
        </fieldset>

        <fieldset>
            <legend>Rangement</legend>
            <?= $partial('admin/partials/page-parente', ['parents' => $data['parents'], 'parent' => $choix('parent', 'parent_id')]) ?>
            <p class="champ">
                <label for="position">Ordre</label>
                <input type="number" id="position" name="position" min="0" max="9999" value="<?= attr($choix('position', 'position')) ?>">
                <span class="champ-aide">Entre pages de même niveau : la plus petite valeur d’abord.</span>
            </p>
        </fieldset>

        <?php if ($libre) : ?>
        <fieldset>
            <legend>Publication</legend>
            <p class="champ">
                <label for="date_publication">Date de publication</label>
                <input type="datetime-local" id="date_publication" name="date_publication" value="<?= attr($datePublication) ?>">
                <span class="champ-aide">
                    Heure de Paris. À venir, une page publiée reste cachée jusque-là. Vide, elle prend la date du jour à
                    sa publication, depuis la liste des pages.
                </span>
            </p>
        </fieldset>
        <?php endif; ?>

        <p class="actions">
            <button type="submit" class="bouton">Enregistrer</button>
            <a class="bouton bouton--secondaire" href="<?= attr($base . '/admin/pages') ?>">Retour à la liste</a>
        </p>
    </form>

    <form method="get" action="<?= attr($action . '/template') ?>" class="formulaire" id="type-et-template">
        <fieldset>
            <legend>Type et template</legend>
            <p class="aide">
                Page de type « <?= e($data['type']->label()) ?> »<?php if (is_string($data['templateTitre'])) : ?>, composée
                d’après « <?= e($data['templateTitre']) ?> »<?php endif; ?>. Choisir une autre template remplace la
                composition de la page ; un avertissement s’affiche d’abord.
            </p>
            <?= $partial('admin/partials/page-type', [
                'type' => $data['type']->value,
                'template' => (string) ($page['template_id'] ?? ''),
                'templates' => $data['templates'],
            ]) ?>
            <p class="actions"><button type="submit" class="bouton bouton--secondaire">Changer de template…</button></p>
        </fieldset>
    </form>
</div>
