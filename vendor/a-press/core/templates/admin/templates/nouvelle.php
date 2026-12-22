<?php

/**
 * Nouvelle template : un titre et un type de page. La composition se règle
 * ensuite, dans la fiche.
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

use APress\Core\Composition\TemplateKind;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
/** @var array{titre: string, type: string} $saisie */
$saisie = $data['saisie'];
$erreur = is_string($data['erreur'] ?? null) ? $data['erreur'] : null;
?>
<div class="admin-page">
    <p class="fil"><a href="<?= attr($base) ?>/admin/templates">Templates</a></p>
    <h1>Nouvelle template</h1>

    <?php if ($erreur !== null) : ?>
    <p class="erreur" role="alert"><?= e($erreur) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= attr($base) ?>/admin/templates" class="formulaire">
        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
        <p class="champ">
            <label for="titre">Titre</label>
            <input type="text" id="titre" name="titre" maxlength="120" required value="<?= attr($saisie['titre']) ?>">
        </p>
        <p class="champ">
            <label for="type">Type de page</label>
            <select id="type" name="type">
                <?php foreach (TemplateKind::cases() as $type) : ?>
                <option value="<?= attr($type->value) ?>"<?php if ($type->value === $saisie['type']) : ?> selected<?php endif; ?>><?= e($type->label()) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p class="actions"><button type="submit" class="bouton">Créer la template</button></p>
    </form>
</div>
