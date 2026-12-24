<?php

/**
 * En-tête global.
 *
 * Le menu est composé en back-office (Paramètres › Menu) ; un thème qui veut un
 * sous-menu sous une entrée `dropdown` remplace ce partiel.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\I18n\Locale;

/** @var Locale $locale */
$locale = $data['locale'];

/** @var array<string, string> $localeSwitch URL équivalente par code de langue */
$localeSwitch = is_array($data['localeSwitch'] ?? null) ? $data['localeSwitch'] : [];

// Rubrique active (déduite de la route par Chrome) et style choisi en réglage.
$section = is_string($data['currentSection'] ?? null) ? $data['currentSection'] : null;
$styleActif = is_string($data['navActiveStyle'] ?? null) ? $data['navActiveStyle'] : 'souligne';

// Menu principal composé par glisser-déposer (retours du 2026-09-25), déjà
// résolu par MenuRenderer : adresse, libellé, partie du site.
/** @var list<array{key: string, href: string, label: string, section: string|null, dropdown: bool}> $entrees */
$entrees = is_array($data['menuItems'] ?? null) ? $data['menuItems'] : [];
// Coordonnées de l'artiste (Contenus › Contact), pour le bas du menu mobile.
$coordonnees = ($data['contactInfo'] ?? null) instanceof APress\Core\Contact\ContactPage ? $data['contactInfo'] : null;
// Identité du site (Paramètres › Global), partagée par View::share.
$site = ($data['site'] ?? null) instanceof APress\Core\Editorial\SiteIdentity
    ? $data['site']
    : APress\Core\Editorial\SiteIdentity::fromStored([]);
?>
<header class="site-tete">
  <?php // Retours du 2026-09-25 : nom du site et langues sur une ligne ; menu sur la suivante. ?>
  <div class="nav nav-haut">
    <a class="brand" href="<?= attr($url->route('home', ['locale' => $locale->value])) ?>"><?php if ($site->name === '') : ?><?= $t('nav.home') ?><?php else : ?><?= e($site->name) ?><?php endif; ?><small><?= e($site->tagline($locale)) ?></small></a>

    <div class="outils-entete">
    <?php // Outils des extensions (Hooks::addHeaderTool) : le panier, par exemple. ?>
    <?php foreach (is_array($data['outilsEntete'] ?? null) ? $data['outilsEntete'] : [] as $outil) : ?>
      <?= $partial($outil, $data) ?>
    <?php endforeach; ?>
    <?php // Sélecteur de langue : vers l'URL équivalente dans l'autre langue,
          // fournie par le contrôleur (05-i18n §2). Muet si l'équivalent manque. ?>
    <?php if ($localeSwitch !== []) : ?>
    <nav class="langues" aria-label="<?= $t('nav.language') ?>">
      <?php foreach (Locale::cases() as $autre) : ?>
        <?php if ($autre === $locale) : ?>
          <span class="langue-courante" aria-current="true"><?= e($autre->nativeName()) ?></span>
        <?php elseif (isset($localeSwitch[$autre->value])) : ?>
          <a href="<?= attr($localeSwitch[$autre->value]) ?>" hreflang="<?= attr($autre->value) ?>"><?= e($autre->nativeName()) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    </div>

    <?php /* Burger, dernier élément de la barre (demande du 2026-10-13) : sous
             900 px il ouvre le menu, qui reprend langues et coordonnées. */ ?>
    <button type="button" class="burger" aria-expanded="false" aria-controls="menu" aria-label="<?= $t('nav.menu') ?>">
      <span class="burger-barres" aria-hidden="true"></span>
    </button>
  </div><!-- /nav-haut -->

  <nav aria-label="<?= $t('nav.main_label') ?>" class="nav-bas" data-actif="<?= attr($styleActif) ?>">
      <ul id="menu">
        <?php foreach ($entrees as $entree) : ?>
          <?php $actif = $entree['section'] !== null && $entree['section'] === $section; ?>
        <li>
          <a href="<?= attr($entree['href']) ?>"<?php if ($actif) : ?> aria-current="page"<?php endif; ?>><?= e($entree['label']) ?></a>
        </li>
        <?php endforeach; ?>

        <?php /* Reprises du menu mobile (demande du 2026-10-13), masquées sur grand
                 écran où la barre du haut les porte déjà. Ordre d'usage : les pages,
                 puis les langues, et les coordonnées pour finir. */ ?>
        <?php if ($localeSwitch !== []) : ?>
        <li class="menu-mobile menu-mobile-langues">
          <?php foreach (Locale::cases() as $autre) : ?>
            <?php if ($autre === $locale) : ?>
          <span class="langue-courante" aria-current="true"><?= e($autre->nativeName()) ?></span>
            <?php elseif (isset($localeSwitch[$autre->value])) : ?>
          <a href="<?= attr($localeSwitch[$autre->value]) ?>" hreflang="<?= attr($autre->value) ?>"><?= e($autre->nativeName()) ?></a>
            <?php endif; ?>
          <?php endforeach; ?>
        </li>
        <?php endif; ?>
        <?php if ($coordonnees !== null && $coordonnees->hasCoordinates()) : ?>
        <li class="menu-mobile menu-mobile-coordonnees">
          <?php if ($coordonnees->address !== '') : ?>
          <address>
            <?php foreach ($coordonnees->addressLines() as $ligne) : ?>
            <span><?= e($ligne) ?></span>
            <?php endforeach; ?>
          </address>
          <?php endif; ?>
          <?php if ($coordonnees->phone !== '') : ?>
          <a href="<?= attr($coordonnees->phoneHref()) ?>"><?= e($coordonnees->phone) ?></a>
          <?php endif; ?>
          <?php if ($coordonnees->email !== '') : ?>
          <a href="<?= attr('mailto:' . $coordonnees->email) ?>"><?= e($coordonnees->email) ?></a>
          <?php endif; ?>
        </li>
        <?php endif; ?>
      </ul>
  </nav>
</header>
