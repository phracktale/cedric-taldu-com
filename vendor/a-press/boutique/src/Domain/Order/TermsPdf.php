<?php

declare(strict_types=1);

namespace APress\Boutique\Domain\Order;

use APress\Core\I18n\Locale;

/**
 * Version PDF des conditions générales de vente, par langue. Réglage
 * `shop.terms_pdf` : { fr, en }, chemins sous public/assets/documents/.
 * Sans réglage, aucun lien : la page des CGV fait foi.
 */
final class TermsPdf
{
    public const SETTING = 'shop.terms_pdf';

    private const PATH = '#^documents/[A-Za-z0-9_-]+\.pdf$#D';

    /**
     * @param array<string, string> $paths par code de langue
     */
    private function __construct(private readonly array $paths)
    {
    }

    /**
     * @param array<mixed> $stored
     */
    public static function fromStored(array $stored): self
    {
        $chemins = [];
        foreach (Locale::cases() as $locale) {
            $chemin = $stored[$locale->value] ?? null;
            if (is_string($chemin) && preg_match(self::PATH, $chemin) === 1) {
                $chemins[$locale->value] = $chemin;
            }
        }

        return new self($chemins);
    }

    public function path(Locale $locale): ?string
    {
        return $this->paths[$locale->value] ?? null;
    }
}
