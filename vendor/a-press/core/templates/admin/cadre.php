<?php

/**
 * Cadre de l'administration, présenté comme WordPress (0.17) : barre du haut,
 * menu latéral, contenu. Le seul : la mise en page du cœur (admin/layout) et
 * celle d'un site l'emploient toutes deux, chacune avec ses données.
 *
 * Il ne dépend que de `$data`, jamais de `$url` ni de `$h` : un site peut le
 * rendre avec son propre moteur de gabarits. Toutes les adresses sont donc
 * reçues complètes, préfixe compris.
 *
 *  - titre, siteNom        titre de l'onglet
 *  - feuilles, script      adresses des fichiers statiques
 *  - scripts               scripts des extensions, après celui du site
 *  - nonce, base, classe   nonce CSP, data-base, classes ajoutées à <body>
 *  - accueil               {url, libelle, courant} : tableau de bord
 *  - siteUrl, env          « Voir le site », environnement hors production
 *  - compte                {nom, role, url, liens, deconnexion, jeton}, ou null
 *                          avant la connexion : ni barre ni menu
 *  - menu                  {libelle, url, picto, courant, entrees} ; une entrée
 *                          null est un séparateur
 *  - flash                 message de retour
 *  - contenu, pied         HTML DÉJÀ ÉCHAPPÉ par les gabarits appelants
 *
 * Aucune balise <script> ni <style> en ligne (CSP).
 *
 * @var array<string, mixed> $data
 */

declare(strict_types=1);

use APress\Core\Ui\Html;

$texte = static fn (string $clef): string => is_string($data[$clef] ?? null) ? $data[$clef] : '';
/** @var array{nom: string, role: string, url: string, liens?: list<array{url: string, libelle: string}>, deconnexion: string, jeton: string}|null $compte */
$compte = is_array($data['compte'] ?? null) ? $data['compte'] : null;
/** @var array{url: string, libelle: string, courant: bool} $accueil */
$accueil = is_array($data['accueil'] ?? null) ? $data['accueil'] : ['url' => '', 'libelle' => 'Administration', 'courant' => false];
/** @var list<array{libelle: string, url: string, picto?: string, courant: bool, entrees: list<array{url: string, libelle: string, courant: bool}|null>}> $menu */
$menu = is_array($data['menu'] ?? null) ? $data['menu'] : [];
/** @var list<string> $feuilles */
$feuilles = is_array($data['feuilles'] ?? null) ? $data['feuilles'] : [];
$nonce = $texte('nonce');
$classes = trim($texte('classe') . ' wp-admin' . ($compte === null ? ' wp-connexion' : ''));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title><?= Html::e($texte('titre')) ?><?php if ($texte('siteNom') !== '') : ?> ‹ <?= Html::e($texte('siteNom')) ?><?php endif; ?> — Administration</title>
<link rel="icon" href="data:,">
<?php foreach ($feuilles as $feuille) : ?>
<link rel="stylesheet" href="<?= Html::attr($feuille) ?>">
<?php endforeach; ?>
<script type="module" src="<?= Html::attr($texte('script')) ?>"<?php if ($nonce !== '') : ?> nonce="<?= Html::attr($nonce) ?>"<?php endif; ?>></script>
<?php foreach (is_array($data['scripts'] ?? null) ? $data['scripts'] : [] as $script) : ?>
<script type="module" src="<?= Html::attr($script) ?>"<?php if ($nonce !== '') : ?> nonce="<?= Html::attr($nonce) ?>"<?php endif; ?>></script>
<?php endforeach; ?>
</head>
<body class="<?= Html::attr($classes) ?>" data-base="<?= Html::attr($texte('base')) ?>">
<a class="skip-link" href="#contenu">Aller au contenu</a>

<?php if ($compte !== null) : ?>
<div id="wpadminbar" role="navigation" aria-label="Barre d’administration">
    <ul class="ab-gauche">
        <li class="ab-site"><a href="<?= Html::attr($accueil['url']) ?>"><span aria-hidden="true">⌂</span> <?= Html::e($accueil['libelle']) ?></a></li>
        <li><a href="<?= Html::attr($texte('siteUrl')) ?>">Voir le site</a></li>
        <?php if ($texte('env') !== '') : ?>
        <li class="ab-env">Préproduction — <?= Html::e($texte('env')) ?></li>
        <?php endif; ?>
    </ul>
    <ul class="ab-droite">
        <li class="ab-compte">
            <a href="<?= Html::attr($compte['url']) ?>">Bonjour, <?= Html::e($compte['nom']) ?></a>
            <ul class="ab-sous-menu">
                <li><span class="ab-role"><?= Html::e($compte['role']) ?></span></li>
                <?php foreach ($compte['liens'] ?? [] as $lien) : ?>
                <li><a href="<?= Html::attr($lien['url']) ?>"><?= Html::e($lien['libelle']) ?></a></li>
                <?php endforeach; ?>
                <li>
                    <form method="post" action="<?= Html::attr($compte['deconnexion']) ?>">
                        <input type="hidden" name="_token" value="<?= Html::attr($compte['jeton']) ?>">
                        <button type="submit" class="lien-bouton">Se déconnecter</button>
                    </form>
                </li>
            </ul>
        </li>
    </ul>
</div>

<div id="adminmenuwrap">
    <nav aria-label="Sections">
        <ul id="adminmenu">
            <li class="menu-top<?= Html::attr($accueil['courant'] ? ' current' : '') ?>">
                <a class="menu-top-lien" href="<?= Html::attr($accueil['url']) ?>"<?php if ($accueil['courant']) : ?> aria-current="page"<?php endif; ?>>
                    <span class="picto" aria-hidden="true">◧</span> Tableau de bord
                </a>
            </li>
            <?php foreach ($menu as $rubrique) : ?>
            <li class="menu-top<?= Html::attr($rubrique['courant'] ? ' wp-has-current-submenu' : '') ?>">
                <a class="menu-top-lien" href="<?= Html::attr($rubrique['url']) ?>"<?php if ($rubrique['courant']) : ?> aria-current="true"<?php endif; ?>>
                    <span class="picto" aria-hidden="true"><?= Html::e($rubrique['picto'] ?? '▤') ?></span> <?= Html::e($rubrique['libelle']) ?>
                </a>
                <ul class="wp-submenu">
                    <li class="wp-submenu-head" aria-hidden="true"><?= Html::e($rubrique['libelle']) ?></li>
                    <?php foreach ($rubrique['entrees'] as $entree) : ?>
                        <?php if ($entree === null) : ?>
                    <li class="wp-submenu-separateur" role="separator"></li>
                        <?php else : ?>
                    <li<?php if ($entree['courant']) : ?> class="current"<?php endif; ?>>
                        <a href="<?= Html::attr($entree['url']) ?>"<?php if ($entree['courant']) : ?> aria-current="page"<?php endif; ?>><?= Html::e($entree['libelle']) ?></a>
                    </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</div>
<?php endif; ?>

<div id="wpcontent">
    <main id="contenu" class="admin-contenu wrap">
        <?php if ($texte('flash') !== '') : ?>
        <p class="notice" role="status"><?= Html::e($texte('flash')) ?></p>
        <?php endif; ?>
<?= $texte('contenu') ?>
    </main>
</div>
<?= $texte('pied') ?>
<?php require __DIR__ . '/composition/illustrations.php'; ?>
</body>
</html>
