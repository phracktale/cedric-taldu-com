<?php

/**
 * Menus du site par glisser-déposer (retours du 2026-09-25) : palette à gauche,
 * menu principal et menu du pied de page à droite. L'ordre est la position.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Navigation\NavMenu;
use APress\Core\Navigation\LinkTarget;

$base = is_string($data['basePath'] ?? null) ? $data['basePath'] : '';
$jeton = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
/** @var array<string, list<LinkTarget>> $palette rubrique → destinations du site */
$palette = is_array($data['palette'] ?? null) ? $data['palette'] : [];
/** @var array<string, string> $libelles nom de chaque destination */
$libelles = is_array($data['libelles'] ?? null) ? $data['libelles'] : [];
/** @var array<string, NavMenu> $menus */
$menus = ['menu_principal' => $data['principal'], 'menu_pied' => $data['pied']];
// Libellé choisi, sinon le nom de la destination.
$nomDe = static fn (array $item): string => $item['labels']['fr'] !== ''
    ? $item['labels']['fr']
    : ($libelles[$item['ref'] === null ? $item['type'] : $item['type'] . ':' . $item['ref']] ?? $item['type']);
$titres = ['menu_principal' => 'Menu principal', 'menu_pied' => 'Menu du pied de page'];

?>
<div class="admin-page">
    <h1>Menu</h1>

    <p class="aide">
        Faites glisser les éléments disponibles dans le menu principal ou le menu du pied de
        page, puis réordonnez-les en les déplaçant : c’est leur position qui décide de l’ordre.
        Au clavier ou sur tablette, utilisez « Ajouter » et les flèches.
    </p>
    <noscript><p class="erreur">Le glisser-déposer demande JavaScript.</p></noscript>

    <form method="post" action="<?= attr($base) ?>/admin/menu" data-autosave class="formulaire">
        <input type="hidden" name="_token" value="<?= attr($jeton) ?>">

        <div class="composer" data-composer>
            <aside class="composer-palette" aria-label="Éléments disponibles">
                <h2>Éléments disponibles</h2>
                <p class="champ">
                    <label for="cible">Ajouter au</label>
                    <select id="cible" data-composer-target>
                        <?php foreach ($titres as $nom => $titre) : ?>
                        <option value="<?= attr($nom) ?>"><?= e($titre) ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <?php foreach ($palette as $rubrique => $cibles) : ?>
                <h3><?= e($rubrique) ?></h3>
                <ul>
                    <?php foreach ($cibles as $cible) : ?>
                    <?= $partial('admin/partials/composer-source', ['item' => ['type' => $cible->type(), 'ref' => $cible->ref(), 'labels' => ['fr' => '', 'en' => '']], 'label' => $cible->label]) ?>
                    <?php endforeach; ?>
                </ul>
                <?php endforeach; ?>

                <h3>Lien direct</h3>
                <div class="composer-lien" data-composer-link>
                    <label>Libellé (français) <input type="text" name="lien_fr" maxlength="60"></label>
                    <label>Libellé (anglais) <input type="text" name="lien_en" maxlength="60"></label>
                    <label>Adresse <input type="text" name="lien_url" maxlength="500" placeholder="/fr/livret ou https://…"></label>
                    <p class="erreur" data-composer-link-error hidden>Un libellé et une adresse « /… » ou « https://… » sont nécessaires.</p>
                    <button type="button" class="eb-btn">+ Ajouter le lien</button>
                </div>
            </aside>

            <div class="composer-zones">
                <?php foreach ($menus as $nom => $menu) : ?>
                <section class="composer-bloc">
                    <h2><?= e($titres[$nom]) ?></h2>
                    <ol class="composer-zone" data-composer-zone data-name="<?= attr($nom) ?>" data-labels
                        aria-label="<?= attr($titres[$nom]) ?>">
                        <?php foreach ($menu->toArray() as $item) : ?>
                        <?= $partial('admin/partials/composer-entree', [
                            'item' => $item,
                            'label' => $nomDe($item),
                            'labels' => true,
                        ]) ?>
                        <?php endforeach; ?>
                    </ol>
                    <input type="hidden" name="<?= attr($nom) ?>" value="<?= attr(json_encode($menu->toArray(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)) ?>">
                </section>
                <?php endforeach; ?>
            </div>
        </div>

        <p class="actions">
            <button type="submit" class="bouton">Enregistrer les menus</button>
        </p>
    </form>
</div>
