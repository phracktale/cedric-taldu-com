<?php

declare(strict_types=1);

namespace App\Service\Media;

use APress\Core\Media\ImageBreakpoints;
use APress\Core\Media\MediaPanels;
use APress\Core\Repository\SettingRepository;
use APress\Core\Request;
use App\Domain\Catalog\PrintSettings;
use APress\Core\Editorial\Page;
use APress\Core\Repository\PageAdminRepository;

/**
 * Panneaux du site dans la médiathèque du cœur : documents PDF des pages,
 * tailles produites et qualité d'impression d'une image.
 */
final class SiteMediaPanels implements MediaPanels
{
    public function __construct(
        private readonly SettingRepository $settings,
        private readonly PageAdminRepository $pages,
    ) {
    }

    public function forIndex(Request $request): array
    {
        $documents = $this->documents();

        return $documents === [] ? [] : [[
            'template' => 'admin/medias/documents',
            'data' => ['basePath' => $request->basePath, 'documents' => $documents],
        ]];
    }

    public function forMedia(Request $request, array $media): array
    {
        $largeur = (int) $media['width'];

        return [[
            'template' => 'admin/medias/tailles-impression',
            'data' => [
                'basePath' => $request->basePath,
                // Une image HD pour tout (demande du 2026-09-30) : impression, affichage.
                'impression' => PrintSettings::fromStored($this->settings->json(PrintSettings::SETTING))
                    ->evaluate($largeur, (int) $media['height']),
                'tailles' => ImageBreakpoints::sourcesForWidth($largeur, ImageBreakpoints::FICHE),
            ],
        ]];
    }

    /**
     * @return list<array{id: int, code: string, titre: string, depose: bool}>
     */
    private function documents(): array
    {
        $documents = [];

        foreach ($this->pages->findAll() as $page) {
            $translations = is_array($page['translations'] ?? null) ? $page['translations'] : [];
            $fr = is_array($translations['fr'] ?? null) ? $translations['fr'] : [];
            $code = Page::documentKeyOf((int) $page['id'], is_string($page['code'] ?? null) ? $page['code'] : null);

            $documents[] = [
                'id' => is_int($page['id'] ?? null) ? $page['id'] : 0,
                'code' => $code,
                'titre' => is_string($fr['title'] ?? null) && $fr['title'] !== '' ? $fr['title'] : $code,
                'depose' => is_string($page['attachment_path'] ?? null),
            ];
        }

        return $documents;
    }
}
