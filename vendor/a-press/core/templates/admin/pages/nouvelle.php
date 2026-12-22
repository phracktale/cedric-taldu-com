<?php

/**
 * Nouvelle page : son titre, son type, la template à copier. Le reste se règle
 * ensuite dans sa fiche.
 *
 * @var array<string, mixed> $data
 * @var callable             $partial
 */

declare(strict_types=1);

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
$erreur = is_string($data['erreur'] ?? null) ? $data['erreur'] : null;
/** @var array<string, mixed> $saisie */
$saisie = is_array($data['saisie'] ?? null) ? $data['saisie'] : [];
$valeur = static fn (string $champ): string => is_string($saisie[$champ] ?? null) ? $saisie[$champ] : '';
?>
<div class="admin-page">
    <p class="fil"><a href="<?= attr($base) ?>/admin/pages">Pages</a></p>
    <h1>Nouvelle page</h1>

    <?php if ($erreur !== null) : ?>
    <p class="erreur" role="alert"><?= e($erreur) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= attr($base) ?>/admin/pages" class="formulaire">
        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
        <p class="champ">
            <label for="titre_fr">Titre</label>
            <input type="text" id="titre_fr" name="titre_fr" maxlength="220" required value="<?= attr($valeur('titre_fr')) ?>">
        </p>
        <p class="champ">
            <label for="titre_en">Titre en anglais (facultatif)</label>
            <input type="text" id="titre_en" name="titre_en" maxlength="220" value="<?= attr($valeur('titre_en')) ?>">
        </p>
        <?= $partial('admin/partials/page-type', ['type' => $valeur('type'), 'template' => $valeur('template'), 'templates' => $data['templates']]) ?>
        <?= $partial('admin/partials/page-parente', ['parents' => $data['parents'], 'parent' => $valeur('parent')]) ?>
        <p class="aide">La template est copiée dans la page. La modifier plus tard ne changera pas cette page.</p>
        <p class="actions"><button type="submit" class="bouton">Créer la page</button></p>
    </form>
</div>
