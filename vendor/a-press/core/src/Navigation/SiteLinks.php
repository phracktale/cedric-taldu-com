<?php

declare(strict_types=1);

namespace APress\Core\Navigation;

use APress\Core\ClockInterface;
use APress\Core\I18n\Locale;
use APress\Core\Repository\PageRepository;
use APress\Core\Repository\PostRepository;

/**
 * Destinations du cœur : accueil, actus, contact, et les pages publiées. Une
 * page dépubliée quitte d'elle-même les menus.
 */
final class SiteLinks implements LinkTargets
{
    public const SECTIONS = 'Rubriques du site';
    public const PAGES = 'Pages';

    /** Pages à code fixe : code → [nom, clef du titre, proposée aux boutons, rang au menu, rang au pied de page]. */
    private const FIXED = [
        'about' => ['À propos', 'nav.about', true, 10, null],
        'booklet' => ['Livret', 'nav.booklet', true, 40, null],
        'legal' => ['Mentions légales', 'footer.legal', false, null, 10],
        'privacy' => ['Confidentialité', 'footer.privacy', false, null, 20],
        'terms' => ['Conditions générales de vente', 'footer.terms', false, null, 30],
    ];

    public function __construct(
        private readonly PageRepository $pages,
        private readonly PostRepository $posts,
        private readonly ClockInterface $clock,
    ) {
    }

    public function targets(): array
    {
        $cibles = [new LinkTarget('home', self::SECTIONS, 'Accueil', 'home', 'nav.home', button: 'home')];

        $publiees = $this->pages->fixedCodes();
        foreach (self::FIXED as $code => [$nom, $titre, $bouton, $menu, $pied]) {
            if (isset($publiees[$code])) {
                $cibles[] = new LinkTarget(
                    'page:' . $code,
                    self::PAGES,
                    $nom,
                    'page.' . $code,
                    $titre,
                    section: $bouton ? $code : null,
                    button: $bouton ? $code : null,
                    inMain: $menu,
                    inFooter: $pied,
                    visible: $publiees[$code],
                );
            }
        }

        // Un lien vers une liste vide donne un site inachevé : masqué tant
        // qu'aucune actu n'est publiée, mais gardé dans le menu composé.
        $cibles[] = new LinkTarget(
            'news',
            self::SECTIONS,
            'Actus',
            'blog.index',
            'nav.news',
            section: 'news',
            button: 'news',
            inMain: 30,
            visible: $this->posts->countPublished($this->clock->now()) > 0,
        );
        $cibles[] = new LinkTarget('contact', self::SECTIONS, 'Contact', 'contact.form', 'nav.contact', section: 'contact', button: 'contact', inMain: 50, inFooter: 40);

        foreach ($this->pages->findFree() as $page) {
            $parametres = [];
            foreach (Locale::cases() as $langue) {
                $parametres[$langue->value] = $page->routeParameters($langue);
            }
            $cibles[] = new LinkTarget(
                'page:' . $page->id,
                self::PAGES,
                $page->title(Locale::reference()),
                $page->routeName(),
                $page->title(...),
                $parametres,
                'page:' . $page->id,
            );
        }

        return $cibles;
    }
}
