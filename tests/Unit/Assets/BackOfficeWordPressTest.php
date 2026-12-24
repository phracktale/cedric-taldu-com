<?php

declare(strict_types=1);

namespace Tests\Unit\Assets;

use PHPUnit\Framework\TestCase;

/**
 * Lot T0 (12-refonte-templates-et-pages §6) : le back-office est présenté
 * comme WordPress, et non comme le site qu'il administre.
 *
 * Jusqu'ici l'habillage WordPress n'était qu'un THÈME facultatif : le réglage
 * `theme.admin` valait « classique », et `admin.css` imposait la charte du site
 * — deux @font-face (Marcellus, Jost) et la palette des maquettes. Pire, même
 * le thème actif ne corrigeait pas tout : `h1, h2, h3 { font-family:
 * 'Marcellus' }` l'emportait, et les titres du back-office sortaient dans le
 * serif de la vitrine.
 *
 * Ce test lit les fichiers. Il n'a pas besoin de la base : il vérifie que la
 * présentation WordPress est la SEULE, dans la feuille comme dans la mise en
 * page, et qu'aucun repli vers la charte du site ne subsiste.
 */
final class BackOfficeWordPressTest extends TestCase
{
    private static function racine(): string
    {
        return dirname(__DIR__, 3);
    }

    /** Feuilles du back-office — écrans du cœur, écrans des extensions, cadre — sans commentaires. */
    private static function css(): string
    {
        return self::feuille('apress/bureau.css') . self::feuillesDesExtensions() . self::feuille('apress/cadre.css');
    }

    private static function feuillesDesExtensions(): string
    {
        $feuilles = glob(self::racine() . '/public/assets/apress/*/admin.css') ?: [];
        self::assertCount(2, $feuilles, 'Galerie et boutique ont chacune leur feuille.');

        return implode('', array_map(
            static fn (string $f): string => self::feuille('apress/' . basename(dirname($f)) . '/admin.css'),
            $feuilles,
        ));
    }

    private static function feuille(string $nom): string
    {
        $css = (string) file_get_contents(self::racine() . '/public/assets/' . $nom);

        return (string) preg_replace('~/\*.*?\*/~s', '', $css);
    }

    private static function layout(): string
    {
        return (string) file_get_contents(self::racine() . '/templates/layouts/admin.php');
    }

    public function test_le_back_office_ne_telecharge_aucune_police_du_site(): void
    {
        $css = self::css();

        // Un outil de travail n'a pas à charger les polices de la vitrine : la
        // police système suffit, et c'est ce que fait WordPress.
        $this->assertStringNotContainsString('@font-face', $css);
        $this->assertStringNotContainsString('Marcellus', $css);
        $this->assertStringNotContainsString('Jost', $css);
    }

    public function test_les_titres_du_back_office_ne_sont_pas_en_serif(): void
    {
        // C'était la règle qui gagnait : elle habillait TOUS les titres du
        // back-office avec le serif du site, thème WordPress actif ou non.
        $this->assertDoesNotMatchRegularExpression(
            '~(?:^|[;{}])\s*h1,\s*h2,\s*h3\s*\{[^}]*font-family~',
            self::css(),
        );
    }

    public function test_la_police_de_base_est_la_pile_systeme(): void
    {
        $this->assertMatchesRegularExpression(
            '~body\.wp-admin\s*\{[^}]*font-family:\s*-apple-system,~',
            self::css(),
        );
    }

    public function test_les_jetons_de_couleur_sont_ceux_de_wordpress(): void
    {
        $css = self::css();

        // Palette WordPress, posée à la racine et non en surcharge de thème.
        $this->assertMatchesRegularExpression('~--encre:\s*#1d2327~i', $css);
        $this->assertMatchesRegularExpression('~--papier:\s*#f0f0f1~i', $css);
        $this->assertMatchesRegularExpression('~--accent:\s*#2271b1~i', $css);

        // Palette des maquettes du site : elle n'a plus rien à faire ici.
        $this->assertStringNotContainsString('#FAF9F6', $css);
        $this->assertStringNotContainsString('#161513', $css);
    }

    public function test_la_mise_en_page_emploie_le_cadre_du_coeur(): void
    {
        $layout = self::layout();

        // Barre et menu ne s'écrivent plus ici : le cœur A-Press (0.17) les
        // porte, pour ses écrans comme pour ceux du site.
        $this->assertStringContainsString('$partial(\'admin/cadre\'', $layout);
        $this->assertStringNotContainsString('id="wpadminbar"', $layout);
        $this->assertStringNotContainsString('id="adminmenu"', $layout);
    }

    public function test_les_feuilles_des_extensions_ne_redisent_pas_le_cadre_du_coeur(): void
    {
        $css = self::feuillesDesExtensions();

        foreach (['#wpadminbar', '#adminmenu', '--accent:', 'body.wp-admin'] as $regle) {
            $this->assertStringNotContainsString($regle, $css);
        }
    }

    public function test_les_fichiers_publies_sont_ceux_du_coeur_installe(): void
    {
        // public/assets/apress/ est commité, comme vendor/ : ce qui est dans le
        // dépôt est ce qui est déployé. Après une montée du cœur, relancer
        // « composer apress:assets ».
        $source = self::racine() . '/vendor/a-press/core/assets/';
        $fichiers = array_map(
            static fn (string $f): string => substr($f, strlen($source)),
            array_filter(glob($source . '{*,*/*,*/*/*}', GLOB_BRACE) ?: [], is_file(...)),
        );

        $this->assertContains('cadre.css', $fichiers);
        foreach (['galerie', 'boutique'] as $extension) {
            $livres = glob(self::racine() . '/vendor/a-press/' . $extension . '/assets/*') ?: [];
            $this->assertNotSame([], $livres);
            foreach ($livres as $fichier) {
                $this->assertFileEquals($fichier, self::racine() . '/public/assets/apress/' . $extension . '/' . basename($fichier));
            }
        }

        foreach ($fichiers as $fichier) {
            $publie = self::racine() . '/public/assets/apress/' . $fichier;
            $this->assertFileExists($publie);
            $this->assertFileEquals($source . $fichier, $publie);
        }
    }

    public function test_chaque_type_de_champ_employe_a_le_style_du_cadre(): void
    {
        $css = (string) file_get_contents(self::racine() . '/public/assets/apress/cadre.css');
        $gabarits = '';
        $dossiers = '{templates,vendor/a-press/{core,galerie,boutique}/templates}';
        foreach (glob(self::racine() . '/' . $dossiers . '/admin/{*,*/*}.php', GLOB_BRACE) ?: [] as $gabarit) {
            $gabarits .= file_get_contents($gabarit);
        }
        preg_match_all('/<input type="([a-z-]+)"/', $gabarits, $types);

        // Ces quatre-là ne sont pas des champs de saisie en ligne.
        foreach (array_diff(array_unique($types[1]), ['hidden', 'checkbox', 'radio', 'file']) as $type) {
            $this->assertStringContainsString('body.wp-admin input[type="' . $type . '"]', $css, $type);
        }
    }

    public function test_il_n_y_a_plus_de_theme_d_administration_alternatif(): void
    {
        // Le choix « classique / façon WordPress » n'existe plus : il n'y a
        // qu'une présentation, celle du cœur.
        $this->assertDirectoryDoesNotExist(self::racine() . '/themes/admin');
    }
}
