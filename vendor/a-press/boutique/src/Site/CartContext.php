<?php

declare(strict_types=1);

namespace APress\Boutique\Site;

use APress\Core\Front\PageContext;
use APress\Core\I18n\Locale;
use APress\Core\Request;

/** Pastille du panier dans l'en-tête de chaque page. */
final class CartContext implements PageContext
{
    public function __construct(private readonly CartState $cart)
    {
    }

    public function data(Request $request, Locale $locale, bool $static): array
    {
        return $static ? ['cartCount' => 0] : $this->cart->state($request);
    }

    public function menuSections(): array
    {
        return [];
    }

    public function cssVariables(): string
    {
        return '';
    }

    public function css(): string
    {
        return '';
    }
}
