<?php

declare(strict_types=1);

namespace APress\Boutique\Site;

use APress\Boutique\Repository\Admin\ProductAdminRepository;
use APress\Boutique\Repository\ProductRepository;
use APress\Boutique\Service\Fulfillment\Printers;
use APress\Core\I18n\Locale;
use APress\Core\I18n\UrlGenerator;
use APress\Galerie\Domain\Artwork;
use APress\Galerie\Site\ArtworkSeller;

/**
 * Vente des œuvres de la galerie : achat et tirages sur la fiche, blocs
 * « Reproductions » et impression dans le formulaire. Branché par l'extension
 * « boutique » : désactivée, la galerie s'affiche sans rien à acheter.
 */
final class ShopSeller implements ArtworkSeller
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly ProductAdminRepository $catalogue,
        private readonly UrlGenerator $url,
        private readonly Printers $printers,
    ) {
    }

    public function page(Artwork $artwork, Locale $locale, bool $preview): array
    {
        return [
            // Un aperçu de brouillon n'en montre aucune : elles n'existent pas
            // encore publiquement.
            'products' => $preview ? [] : $this->products->findPublishedForArtwork($artwork->id, $locale),
            'cartAddUrl' => $this->url->route('cart.add', ['locale' => $locale->value]),
            // Gabarits montrés par la fiche du thème neutre ; un thème peut les ignorer.
            'encartAchat' => 'partials/boutique/achat',
            'encartOffres' => 'partials/boutique/offres',
        ];
    }

    public function formPanels(?array $artwork): array
    {
        return [
            'vente' => ['template' => 'admin/boutique/oeuvre-reproductions', 'data' => [
                'tirages' => $artwork === null ? [] : $this->catalogue->findForArtwork((int) $artwork['id']),
                'impression' => $this->printers->current() !== null,
            ]],
            'image' => ['template' => 'admin/boutique/oeuvre-image', 'data' => []],
        ];
    }
}
