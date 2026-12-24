<?php

declare(strict_types=1);

namespace APress\Boutique\Site;

use APress\Boutique\Repository\CartRepository;
use APress\Core\CookieFactory;
use APress\Core\Front\VisitorState;
use APress\Core\Request;

/**
 * Nombre d'articles du panier : lecture seule, sans jamais créer de panier
 * (voir CartRepository::countByToken).
 */
final class CartState implements VisitorState
{
    /** Cookie du panier, comme dans CartController (03-boutique §2). */
    private const COOKIE = CookieFactory::PREFIX . 'cart';

    public function __construct(private readonly CartRepository $carts)
    {
    }

    public function state(Request $request): array
    {
        return ['cartCount' => $this->carts->countByToken($request->cookie(self::COOKIE))];
    }
}
