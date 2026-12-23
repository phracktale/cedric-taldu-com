<?php

declare(strict_types=1);

namespace Tests\Unit\Service\View;

use App\Service\View\AdminMenu;
use PHPUnit\Framework\TestCase;

/**
 * Menu du back-office regroupé en rubriques (retours du 2026-09-25).
 */
final class AdminMenuTest extends TestCase
{
    /** Ce que déclare l'extension « galerie » (a-press/galerie). */
    private const GALERIE = [
        ['chemin' => '/admin/galeries', 'libelle' => 'Galeries', 'groupe' => 'Galerie'],
        ['chemin' => '/admin/oeuvres', 'libelle' => 'Œuvres', 'groupe' => 'Galerie'],
        ['chemin' => '/admin/mise-en-page', 'libelle' => 'Mise en page', 'groupe' => 'Galerie'],
    ];

    /** Avec l'extension « boutique » (extensions/boutique), dont les entrées suivent. */
    private const BOUTIQUE = [
        ...self::GALERIE,
        ['chemin' => '/admin/facturation', 'libelle' => 'Facturation', 'groupe' => 'Boutique'],
        ['chemin' => '/admin/commandes', 'libelle' => 'Commandes', 'groupe' => 'Boutique'],
        ['chemin' => '/admin/livraison', 'libelle' => 'Livraisons', 'groupe' => 'Boutique'],
        ['chemin' => '/admin/impression', 'libelle' => 'Impression', 'groupe' => 'Paramètres'],
    ];

    public function test_sans_la_boutique_le_catalogue_forme_la_rubrique_galerie(): void
    {
        $groupes = AdminMenu::groups(self::GALERIE);

        $this->assertSame('Galerie', $groupes[1]['label']);
        $this->assertSame(['Galeries', 'Œuvres', 'Mise en page'], $this->libelles($groupes[1]));
        $this->assertNotContains('Impression', $this->libelles($groupes[3]));
    }

    public function test_sans_galerie_ni_boutique_aucune_rubrique_vide(): void
    {
        $this->assertSame(['Contenus', 'Modules', 'Paramètres'], array_column(AdminMenu::groups(), 'label'));
    }

    public function test_une_entree_d_extension_pour_une_rubrique_inconnue_va_dans_extensions(): void
    {
        $groupes = AdminMenu::groups([...self::GALERIE, ['chemin' => '/admin/demo', 'libelle' => 'Démo', 'groupe' => 'Inexistante']]);

        $this->assertSame('Extensions', $groupes[3]['label']);
    }

    public function test_les_rubriques_et_leurs_entrees_suivent_l_ordre_demande(): void
    {
        $groupes = AdminMenu::groups(self::BOUTIQUE);

        $this->assertSame(['Contenus', 'Boutique', 'Modules', 'Paramètres'], array_column($groupes, 'label'));
        $this->assertSame(['Médiathèque', 'Pages'], $this->libelles($groupes[0]));
        $this->assertSame(['Galeries', 'Œuvres', 'Mise en page', null, 'Facturation', 'Commandes', 'Livraisons'], $this->libelles($groupes[1]));
        $this->assertSame(['Messages', 'Newsletter'], array_slice($this->libelles($groupes[2]), 0, 2));
        $this->assertSame(['Apparence', 'Menu'], array_values(array_intersect($this->libelles($groupes[3]), ['Apparence', 'Menu'])));
        // Spec 12, lot T3 : la bibliothèque de blocs suit les templates.
        $this->assertSame(['Templates', 'Blocs'], array_values(array_intersect($this->libelles($groupes[3]), ['Templates', 'Blocs'])));
        // Historique des versions (demande du 2026-09-30), en fin de Paramètres.
        $this->assertSame('Historique', array_slice($this->libelles($groupes[3]), -1)[0]);
        // L'impression (boutique) se range dans Paramètres, avant la gestion des extensions.
        $this->assertSame(['Impression', 'Extensions', 'Historique'], array_slice($this->libelles($groupes[3]), -3));
    }

    public function test_la_gestion_des_extensions_figure_dans_parametres_avant_historique(): void
    {
        $parametres = $this->libelles(AdminMenu::groups(self::GALERIE)[3]);

        $this->assertSame(['Extensions', 'Historique'], array_slice($parametres, -2));
    }

    public function test_les_pages_des_extensions_actives_forment_une_rubrique_avant_parametres(): void
    {
        $extension = ['chemin' => '/admin/demo', 'libelle' => 'Démo'];

        $groupes = AdminMenu::groups([...self::BOUTIQUE, $extension]);

        $this->assertSame(['Contenus', 'Boutique', 'Modules', 'Extensions', 'Paramètres'], array_column($groupes, 'label'));
        $this->assertSame('Extensions', AdminMenu::groupOf('/admin/demo/3', [$extension]));
    }

    public function test_la_rubrique_de_la_page_courante_est_reperee(): void
    {
        $this->assertSame('Boutique', AdminMenu::groupOf('/admin/commandes/12', self::BOUTIQUE));
        $this->assertSame('Contenus', AdminMenu::groupOf('/admin/pages'));
        // Contenu des blocs de l'accueil : ouvert depuis la page Accueil.
        $this->assertSame('Contenus', AdminMenu::groupOf('/admin/accueil/hero'));
        $this->assertNull(AdminMenu::groupOf('/admin'));
    }

    /**
     * @param array{label: string, items: list<array{chemin: string, libelle: string}|null>} $groupe
     * @return list<string|null>
     */
    private function libelles(array $groupe): array
    {
        return array_map(static fn (?array $item): ?string => $item['libelle'] ?? null, $groupe['items']);
    }
}
