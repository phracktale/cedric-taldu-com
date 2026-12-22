<?php

declare(strict_types=1);

namespace App\Service\Site;

use APress\Core\Composition\CoreBlocks;
use APress\Core\Contact\ContactListener;
use APress\Core\Contact\ContactSubjects;
use APress\Core\Container;
use APress\Core\Editorial\HomeBlockData;
use APress\Core\Editorial\HomeSection;
use APress\Core\Extension\Hooks;
use APress\Core\Front\PageContext;
use APress\Core\Front\PublicPages;
use APress\Core\Front\VisitorState;
use APress\Core\Navigation\LinkTargets;
use APress\Core\Repository\SettingRepository;
use App\Domain\Editorial\ContentTemplate;
use App\Domain\Editorial\TermsPdf;
use App\Domain\Editorial\Theme;

/**
 * Ce que les galeries et la boutique ajoutent au CMS, par les seules accroches
 * du cœur (spec 13, lot A2) — comme le ferait une extension. Le lot A3 en fait
 * l'extension « galerie » : cette classe la suivra.
 *
 * Les services nommés ici sont câblés dans config/services.php.
 */
final class SiteHooks
{
    /** Adresse du bouton dans le modèle « appel à l'action ». */
    private const CTA_URL = '/fr/galerie';

    public static function register(Hooks $hooks): void
    {
        $hooks->contribute(PublicPages::class, GalleryPages::class);
        $hooks->contribute(LinkTargets::class, GalleryLinks::class);
        $hooks->contribute(HomeBlockData::class, GalleryHomeBlocks::class);
        $hooks->contribute(PageContext::class, GalleryContext::class);
        $hooks->contribute(VisitorState::class, CartState::class);
        $hooks->contribute(ContactSubjects::class, ArtworkSubjects::class);
        $hooks->contribute(ContactListener::class, NewsletterOptIn::class);

        self::homeSections($hooks);
        self::settingTitles($hooks);

        // Le modèle d'appel à l'action mène ici à la galerie.
        $cta = CoreBlocks::registry()->presets()['cta'];
        $hooks->addBlockPreset('cta', $cta['label'], self::withButtonUrl($cta['blocks']));

        $hooks->shareWithTemplates('termsPdf', static fn (Container $c): TermsPdf => TermsPdf::fromStored(self::setting($c, TermsPdf::SETTING)));
        // Boutique active (extension A-Press, lot 3) : sans elle, aucun lien vers le
        // panier ou l'espace client, aucun formulaire d'achat.
        $hooks->shareWithTemplates('boutique', static fn (): bool => $hooks->isBooted('boutique'));
        // Case facultative du formulaire de contact (NewsletterOptIn).
        $hooks->shareWithTemplates('contactCases', static fn (): array => ['newsletter' => 'newsletter.consent']);
        // Vignettes nettes (2026-09-30) : le facteur de zoom entre dans le choix des fichiers.
        $hooks->shareWithTemplates('vignetteZoom', static fn (Container $c): int => Theme::zoom(self::setting($c, Theme::IMAGES_SETTING)['zoom'] ?? null));
    }

    /** Modules de l'accueil, à leur rang d'origine (02-front-public §2). */
    private static function homeSections(Hooks $hooks): void
    {
        $surtitre = ['Surtitre', 'text', HomeSection::SHORT];
        $titre = ['Titre', 'text', HomeSection::SHORT];

        $hooks->addHomeSection(new HomeSection(
            'vitrine',
            'vitrine',
            'Vitrine (3 œuvres)',
            'home.showcase',
            20,
            picks: 'Œuvres présentées',
            illustration: 'columns',
        ));
        // Retour client du 2026-09-29 : titres du bloc Galeries modifiables.
        $hooks->addHomeSection(new HomeSection('galeries', 'galeries', 'Grille des galeries', 'home.galleries', 40, [
            'eyebrow' => $surtitre,
            'title' => $titre,
            'intro' => ['Introduction', 'textarea', HomeSection::LONG],
        ]));
        $hooks->addHomeSection(new HomeSection('boutique', 'bande-boutique', 'Bande boutique', 'home.shop', 50, [
            'eyebrow' => $surtitre,
            'title' => $titre,
            'text' => ['Texte', 'textarea', HomeSection::LONG],
        ], ['target' => 'galleries', 'style' => 'plein', 'label' => 'home.shop_cta'], illustration: 'cta'));
    }

    private static function settingTitles(Hooks $hooks): void
    {
        foreach (ContentTemplate::TYPES as $type => [$libelle]) {
            $hooks->addSettingTitle(ContentTemplate::settingKey($type), 'Mise en page « ' . $libelle . ' »');
        }
        $hooks->addSettingTitle('gallery.page', 'Page « Galerie »');
        $hooks->addSettingTitle('works.sort', 'Classement de « Toutes les œuvres »');
        $hooks->addSettingTitle('print.settings', 'Formats d’impression');
        $hooks->addSettingTitle('shipping', 'Livraisons');
    }

    /**
     * @return array<string, mixed>
     */
    private static function setting(Container $c, string $key): array
    {
        $settings = $c->get(SettingRepository::class);
        assert($settings instanceof SettingRepository);

        return $settings->json($key);
    }

    /**
     * @param  list<array<string, mixed>> $blocks
     * @return list<array<string, mixed>>
     */
    private static function withButtonUrl(array $blocks): array
    {
        return array_map(static function (array $block): array {
            if ($block['type'] === 'button' && is_array($block['props'] ?? null)) {
                $block['props']['url'] = self::CTA_URL;
            }
            if (is_array($block['children'] ?? null)) {
                /** @var list<array<string, mixed>> $children */
                $children = $block['children'];
                $block['children'] = self::withButtonUrl($children);
            }

            return $block;
        }, $blocks);
    }
}
