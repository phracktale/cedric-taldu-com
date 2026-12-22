<?php

declare(strict_types=1);

namespace APress\Core\Navigation;

use APress\Core\I18n\Locale;
use Closure;

/**
 * Une destination du site, que visent les menus et les boutons.
 */
final class LinkTarget
{
    /**
     * @param string                                   $key        « home », « page:12 », « category:3 »
     * @param string                                   $group      rubrique de la palette des menus
     * @param string                                   $label      nom en back-office
     * @param string|Closure(Locale): string           $title      clef de traduction, ou titre de l'élément
     * @param array<string, array<string, string>>     $parameters paramètres de la route par langue
     * @param string|null                              $section    partie du site, pour signaler l'entrée active
     * @param string|null                              $button     nom de la cible pour un bouton ; null : non proposée
     * @param string|null                              $buttonLabel nom de la cible pour un bouton, s'il diffère de $label
     * @param string|null                              $buttonChoice libellé d'une cible à préciser (« Une galerie
     *                                                             précise ») : $button est commun, ref() précise
     * @param int|null                                 $inMain     rang dans le menu principal d'origine
     * @param int|null                                 $inFooter   rang dans le pied de page d'origine
     * @param bool                                     $dropdown   ouvre un sous-menu, que le thème compose
     * @param bool                                     $visible    false : gardée dans les réglages, pas affichée
     */
    public function __construct(
        public readonly string $key,
        public readonly string $group,
        public readonly string $label,
        public readonly string $route,
        public readonly string|Closure $title,
        public readonly array $parameters = [],
        public readonly ?string $section = null,
        public readonly ?string $button = null,
        public readonly ?string $buttonLabel = null,
        public readonly ?string $buttonChoice = null,
        public readonly ?int $inMain = null,
        public readonly ?int $inFooter = null,
        public readonly bool $dropdown = false,
        public readonly bool $visible = true,
    ) {
    }

    public function type(): string
    {
        return explode(':', $this->key, 2)[0];
    }

    public function ref(): ?string
    {
        return explode(':', $this->key, 2)[1] ?? null;
    }
}
