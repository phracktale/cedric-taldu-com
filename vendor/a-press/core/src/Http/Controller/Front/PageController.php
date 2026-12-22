<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller\Front;

use APress\Core\Exception\NotFoundException;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Editorial\Page;
use APress\Core\Exception\InvalidSlug;
use APress\Core\I18n\Locale;
use APress\Core\Slug;
use APress\Core\Repository\PageRepository;
use APress\Core\Front\PageView;

/**
 * Pages du site : les cinq pages à code fixe (02-front §6), et celles créées en
 * back-office, à leur slug (spec 12, lot T4).
 *
 * PageView la rend d'après SA composition. Une page dépubliée renvoie 404 (06-securite
 * §8, pas d'énumération) ; les pages réglementaires restent toujours publiées.
 */
final class PageController
{
    public function __construct(
        private readonly PageRepository $pages,
        private readonly PageView $view,
    ) {
    }

    public function about(Request $request): Response
    {
        return $this->show($request, 'about');
    }

    public function booklet(Request $request): Response
    {
        return $this->show($request, 'booklet');
    }

    public function legal(Request $request): Response
    {
        return $this->show($request, 'legal');
    }

    public function privacy(Request $request): Response
    {
        return $this->show($request, 'privacy');
    }

    public function terms(Request $request): Response
    {
        return $this->show($request, 'terms');
    }

    /** Page créée en back-office : son slug fait son adresse. */
    public function free(Request $request): Response
    {
        try {
            $slug = Slug::fromString((string) $request->attribute('slug'));
        } catch (InvalidSlug) {
            throw new NotFoundException('Page introuvable.');
        }

        return $this->render($request, $this->pages->findBySlug(self::locale($request), $slug));
    }

    private function show(Request $request, string $code): Response
    {
        return $this->render($request, $this->pages->findByCode($code));
    }

    private function render(Request $request, ?Page $page): Response
    {
        return $this->view->response($request, 'front/page', $page ?? throw new NotFoundException('Page introuvable.'));
    }

    private static function locale(Request $request): Locale
    {
        return Locale::fromString($request->attribute('locale') ?? Locale::reference()->value);
    }
}
