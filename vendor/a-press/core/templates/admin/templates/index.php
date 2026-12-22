<?php

/**
 * Paramètres › Templates : la liste des titres, et par ligne ce que l'état de
 * la template autorise (spec 12, §5).
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

use APress\Core\Composition\Template;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
/** @var list<Template> $templates */
$templates = is_array($data['templates'] ?? null) ? $data['templates'] : [];
$archivees = ($data['archivees'] ?? false) === true;
$nombreArchivees = is_int($data['nombreArchivees'] ?? null) ? $data['nombreArchivees'] : 0;
$erreur = is_string($data['erreur'] ?? null) ? $data['erreur'] : null;
$adresse = $base . '/admin/templates';
?>
<div class="admin-page">
    <div class="admin-bloc-tete">
        <h1>Templates</h1>
        <p class="actions"><a class="bouton" href="<?= attr($adresse) ?>/nouvelle">Nouvelle template</a></p>
    </div>

    <?php if ($erreur !== null) : ?>
    <p class="erreur" role="alert"><?= e($erreur) ?></p>
    <?php endif; ?>

    <?php if ($archivees || $nombreArchivees > 0) : ?>
    <p class="aide">
        <?php if ($archivees) : ?>
        <a href="<?= attr($adresse) ?>">Templates actives</a> · <strong>Archivées</strong>
        <?php else : ?>
        <strong>Actives</strong> · <a href="<?= attr($adresse) ?>?etat=archivees">Archivées (<?= e($nombreArchivees) ?>)</a>
        <?php endif; ?>
    </p>
    <?php endif; ?>

    <?php if ($templates === []) : ?>
    <p>Aucune template archivée.</p>
    <?php else : ?>
    <table class="tableau">
        <thead>
            <tr>
                <th scope="col">Titre</th>
                <th scope="col" class="colonne-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($templates as $template) : ?>
            <?php $fiche = $adresse . '/' . $template->id; ?>
            <tr>
                <td><?= e($template->title) ?></td>
                <td class="colonne-actions">
                    <div class="actions-ligne">
                    <?php if (!$template->isArchived()) : ?>
                        <a class="bouton bouton--secondaire" href="<?= attr($fiche) ?>" aria-label="Éditer « <?= attr($template->title) ?> »">Éditer</a>
                        <?php if (!$template->isBuiltin()) : ?>
                        <form method="post" action="<?= attr($fiche) ?>/archivage">
                            <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
                            <button type="submit" class="bouton bouton--secondaire" aria-label="Archiver « <?= attr($template->title) ?> »">Archiver</button>
                        </form>
                        <?php endif; ?>
                    <?php else : ?>
                        <form method="post" action="<?= attr($fiche) ?>/restauration">
                            <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
                            <button type="submit" class="bouton bouton--secondaire" aria-label="Restaurer « <?= attr($template->title) ?> »">Restaurer</button>
                        </form>
                        <form method="post" action="<?= attr($fiche) ?>/suppression"
                              data-confirmation="Supprimer définitivement cette template ? Les pages déjà créées ne changent pas.">
                            <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
                            <button type="submit" class="bouton bouton--danger" aria-label="Supprimer « <?= attr($template->title) ?> »">Supprimer</button>
                        </form>
                    <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
