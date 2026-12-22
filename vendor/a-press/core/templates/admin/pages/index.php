<?php

/**
 * Contenus › Pages : toutes les pages, chacune suivie de ses pages enfants
 * (04-back-office §9, spec 12).
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

use APress\Core\Composition\TemplateKind;
use APress\Core\Repository\PageAdminRepository;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
$erreur = is_string($data['erreur'] ?? null) ? $data['erreur'] : null;

/** @var list<array<string, mixed>> $pages */
$pages = is_array($data['pages'] ?? null) ? $data['pages'] : [];

$maintenant = (string) $data['maintenant'];
?>
<div class="admin-page">
    <div class="admin-bloc-tete">
        <h1>Pages</h1>
        <p class="actions"><a class="bouton" href="<?= attr($base) ?>/admin/pages/nouvelle">Nouvelle page</a>
            <a class="bouton bouton--secondaire" href="<?= attr($base . '/admin/pages/nouvelle?parent=' . $data['actus']) ?>">Nouvelle actu</a></p>
    </div>

    <?php if ($erreur !== null) : ?>
    <p class="erreur" role="alert"><?= e($erreur) ?></p>
    <?php endif; ?>

    <table class="tableau">
        <thead>
            <tr>
                <th scope="col">Page</th>
                <th scope="col">Type</th>
                <th scope="col">État</th>
                <th scope="col" class="colonne-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($pages as $page) : ?>
            <?php
            $fr = is_array($page['translations']['fr'] ?? null) ? $page['translations']['fr'] : [];
            $titre = (string) ($fr['title'] ?? $page['code'] ?? 'Sans titre');
            $publie = ($page['is_published'] ?? false) === true;
            $verrouillee = in_array($page['code'], PageAdminRepository::ALWAYS_PUBLISHED, true);
            $fiche = $base . '/admin/pages/' . $page['id'];
            ?>
            <tr>
                <td>
                    <?= e(str_repeat('— ', (int) $page['depth'])) ?><a href="<?= attr($fiche) ?>"><?= e($titre) ?></a>
                </td>
                <td><?= e(TemplateKind::tryFrom((string) $page['page_type'])?->label() ?? '') ?></td>
                <td>
                    <?php if ($publie && is_string($page['published_at']) && $page['published_at'] > $maintenant) : ?>
                    <span class="pastille pastille--brouillon">Programmée</span>
                    <?php elseif ($publie) : ?>
                    <span class="pastille pastille--publie">Publiée</span>
                    <?php else : ?>
                    <span class="pastille pastille--brouillon">Non publiée</span>
                    <?php endif; ?>
                </td>
                <td class="colonne-actions">
                    <div class="actions-ligne">
                    <a class="bouton bouton--secondaire" href="<?= attr($fiche) ?>" aria-label="Éditer « <?= attr($titre) ?> »">Éditer</a>
                    <?php if (!$verrouillee) : ?>
                    <form method="post" action="<?= attr($fiche . '/publication') ?>">
                        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
                        <button type="submit" class="bouton bouton--secondaire"><?php if ($publie) : ?>Dépublier<?php else : ?>Publier<?php endif; ?></button>
                    </form>
                    <?php else : ?>
                    <span class="champ-aide">Toujours accessible</span>
                    <?php endif; ?>
                    <?php if ($page['code'] === null) : ?>
                    <form method="post" action="<?= attr($fiche . '/suppression') ?>"
                          data-confirmation="Supprimer cette page ? Ses pages enfants remontent d’un niveau. Elle reste restaurable depuis l’historique.">
                        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">
                        <button type="submit" class="bouton bouton--danger" aria-label="Supprimer « <?= attr($titre) ?> »">Supprimer</button>
                    </form>
                    <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
