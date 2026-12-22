<?php

declare(strict_types=1);

namespace APress\Core\Composition;

/**
 * Quand un bloc produit son HTML, ce qui compte pour un site statique.
 */
enum BlockFamily
{
    /** Cuit : figé dans la page au moment de la génération. */
    case Baked;

    /** Vivant : exige PHP à chaque visite (panier, formulaire…). */
    case Live;
}
