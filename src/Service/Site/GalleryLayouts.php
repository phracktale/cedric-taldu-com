<?php

declare(strict_types=1);

namespace App\Service\Site;

use APress\Core\Composition\Block;
use APress\Core\Front\PlacedBlocks;
use APress\Core\I18n\Locale;
use APress\Core\Media\Media;
use APress\Core\Repository\SettingRepository;
use App\Domain\Editorial\ContentTemplate;

/**
 * Mise en page d'une galerie ou d'une œuvre, composée en back-office (Boutique ›
 * Mise en page) : ordre des sections et blocs de la bibliothèque qui y sont placés.
 */
final class GalleryLayouts
{
    public function __construct(
        private readonly SettingRepository $settings,
        private readonly PlacedBlocks $placed,
    ) {
    }

    /**
     * Chaque section désigne un partiel `sections/{type}/{clef}` : seule une clef
     * de la liste fermée y parvient.
     *
     * @return array{sections: list<string>, contentBlocks: array<int, array{blocks: list<Block>, medias: array<int, Media>}>}
     */
    public function data(string $type, Locale $locale): array
    {
        $sections = ContentTemplate::fromStored($type, $this->settings->json(ContentTemplate::settingKey($type)))->sections();

        return ['sections' => $sections, 'contentBlocks' => $this->placed->load($sections, $locale)];
    }
}
