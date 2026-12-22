<?php

/**
 * Exposition d'une actu (demandes du 2026-09-30 et du 2026-10-26).
 *
 *  - page    ligne de la page
 *  - saisie  formulaire refusé, qui prime sur la base
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

/** @var array<string, mixed> $page */
$page = $data['page'];
/** @var array<string, string> $saisie */
$saisie = $data['saisie'];

$valeur = static function (string $champ, string $langue, string $colonne) use ($saisie, $page): string {
    $poste = $saisie[$champ . '_' . $langue] ?? null;

    return is_string($poste) ? $poste : (string) ($page['translations'][$langue][$colonne] ?? '');
};

$champNeutre = static function (string $champ, string $colonne) use ($saisie, $page): string {
    $poste = $saisie[$champ] ?? null;

    if (is_string($poste)) {
        return $poste;
    }

    return is_string($page[$colonne] ?? null) ? $page[$colonne] : '';
};

$langues = ['fr' => 'Français', 'en' => 'English'];

// Valeur par défaut, nombre en centimes : $champNeutre ne les lit pas.
$statutEvenement = is_string($saisie['statut_evenement'] ?? null)
    ? $saisie['statut_evenement']
    : (is_string($page['event_status'] ?? null) ? $page['event_status'] : 'scheduled');
$paysEvenement = $champNeutre('pays_evenement', 'event_country');
$paysEvenement = $paysEvenement === '' ? 'FR' : $paysEvenement;
$entreeEvenement = is_string($saisie['entree_evenement'] ?? null)
    ? $saisie['entree_evenement']
    : (is_int($page['event_price_cents'] ?? null)
        ? str_replace('.', ',', rtrim(rtrim(number_format($page['event_price_cents'] / 100, 2, '.', ''), '0'), '.'))
        : '');
?>
<fieldset>
    <legend>Exposition (facultatif)</legend>
    <div class="grille-champs">
        <p class="champ">
            <label for="date_evenement">Date de début</label>
            <input type="date" id="date_evenement" name="date_evenement"
                   value="<?= attr($champNeutre('date_evenement', 'event_date')) ?>">
            <span class="champ-aide">Renseignée, l’article est présenté comme une exposition.</span>
        </p>
        <p class="champ">
            <label for="date_fin">Date de fin</label>
            <input type="date" id="date_fin" name="date_fin"
                   value="<?= attr($champNeutre('date_fin', 'event_end_date')) ?>">
            <span class="champ-aide">Vide pour un événement d’un seul jour.</span>
        </p>
        <p class="champ">
            <label for="lieu_evenement">Nom du lieu</label>
            <input type="text" id="lieu_evenement" name="lieu_evenement" maxlength="200"
                   value="<?= attr($champNeutre('lieu_evenement', 'event_place')) ?>">
            <span class="champ-aide">Nom de la galerie, du musée, du salon… sans l’adresse.</span>
        </p>
        <?php // 2026-10-26 : adresse en champs séparés, pour le balisage Event (PostalAddress). ?>
        <p class="champ">
            <label for="rue_evenement">Rue</label>
            <input type="text" id="rue_evenement" name="rue_evenement" maxlength="200"
                   value="<?= attr($champNeutre('rue_evenement', 'event_street')) ?>">
        </p>
        <p class="champ">
            <label for="code_postal_evenement">Code postal</label>
            <input type="text" id="code_postal_evenement" name="code_postal_evenement" maxlength="16"
                   value="<?= attr($champNeutre('code_postal_evenement', 'event_postal_code')) ?>">
        </p>
        <p class="champ">
            <label for="ville_evenement">Ville</label>
            <input type="text" id="ville_evenement" name="ville_evenement" maxlength="120"
                   value="<?= attr($champNeutre('ville_evenement', 'event_city')) ?>">
        </p>
        <p class="champ">
            <label for="pays_evenement">Pays</label>
            <input type="text" id="pays_evenement" name="pays_evenement" maxlength="2"
                   value="<?= attr($paysEvenement) ?>">
            <span class="champ-aide">Deux lettres : FR pour la France, BE pour la Belgique…</span>
        </p>
        <p class="champ">
            <label for="statut_evenement">Statut</label>
            <select id="statut_evenement" name="statut_evenement">
                <?php foreach (APress\Core\Editorial\EventStatus::cases() as $statut) : ?>
                <option value="<?= attr($statut->value) ?>"<?php if ($statut->value === $statutEvenement) : ?> selected<?php endif; ?>><?= e($statut->adminLabel()) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p class="champ">
            <label for="organisateur_evenement">Organisateur</label>
            <input type="text" id="organisateur_evenement" name="organisateur_evenement" maxlength="200"
                   value="<?= attr($champNeutre('organisateur_evenement', 'event_organizer')) ?>">
        </p>
        <p class="champ">
            <label for="site_organisateur_evenement">Site de l’organisateur</label>
            <input type="url" id="site_organisateur_evenement" name="site_organisateur_evenement" maxlength="500"
                   placeholder="https://"
                   value="<?= attr($champNeutre('site_organisateur_evenement', 'event_organizer_url')) ?>">
        </p>
        <p class="champ">
            <label for="entree_evenement">Entrée (€)</label>
            <input type="text" id="entree_evenement" name="entree_evenement" inputmode="decimal" maxlength="12"
                   value="<?= attr($entreeEvenement) ?>">
            <span class="champ-aide">0 pour une entrée libre ; vide si vous ne savez pas.</span>
        </p>
        <p class="champ">
            <label for="lien_evenement">Lien (site du lieu, billetterie…)</label>
            <input type="url" id="lien_evenement" name="lien_evenement" maxlength="500"
                   placeholder="https://"
                   value="<?= attr($champNeutre('lien_evenement', 'event_url')) ?>">
        </p>
    </div>
    <?php foreach ($langues as $langue => $libelle) : ?>
    <p class="champ">
        <label for="description_evenement_<?= attr($langue) ?>">Description (<?= e($libelle) ?>)</label>
        <textarea id="description_evenement_<?= attr($langue) ?>"
                  name="description_evenement_<?= attr($langue) ?>" rows="3"
                  maxlength="2000"><?= e($valeur('description_evenement', $langue, 'event_description')) ?></textarea>
        <?php if ($langue === 'fr') : ?>
        <span class="champ-aide">Horaires, vernissage, œuvres présentées… Texte simple, affiché avec les dates.</span>
        <?php endif; ?>
    </p>
    <?php endforeach; ?>
</fieldset>
