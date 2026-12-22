<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller;

use APress\Core\Exception\NotFoundException;
use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Composition\ContentBlock;
use APress\Core\Repository\ContentBlockRepository;
use APress\Core\Repository\MediaRepository;
use APress\Core\Editorial\BlockShelf;
use APress\Core\Media\CoverUpload;
use APress\Core\Exception\UploadRejected;
use APress\Core\Composition\BlockSanitizer;
use APress\Core\Ui\AdminPages;
use APress\Core\Composition\BlockRegistry;

/**
 * Paramètres › Blocs : bibliothèque de blocs réutilisables (retours du
 * 2026-09-25). Création depuis un modèle de section, édition dans l'éditeur
 * de blocs (contenu et design, par langue), illustration, suppression.
 */
final class ContentBlockController
{
    private const NAME_MAX = 120;

    public function __construct(
        private readonly AdminPages $chrome,
        private readonly ContentBlockRepository $blocks,
        private readonly BlockSanitizer $sanitizer,
        private readonly BlockRegistry $blockTypes,
        private readonly BlockShelf $shelf,
        private readonly CoverUpload $covers,
        private readonly MediaRepository $medias,
    ) {
    }

    public function index(Request $request): Response
    {
        return $this->liste($request);
    }

    public function create(Request $request): Response
    {
        $nom = self::name($request->input('nom'));
        if ($nom === '') {
            return $this->liste($request, 'Donnez un nom au bloc.', 422);
        }

        $modele = $this->blockTypes->presets()[(string) $request->input('modele')] ?? null;
        $contenu = $this->sanitizer->sanitizeJson(json_encode($modele['blocks'] ?? [], JSON_THROW_ON_ERROR));
        $id = $this->blocks->create($nom, $contenu, $this->chrome->now());

        $this->chrome->audit()->record($this->chrome->currentUserId(), 'content_block.create', $request, 'content_block', $id);

        return RedirectResponse::to($request->basePath . '/admin/blocs/' . $id);
    }

    public function edit(Request $request): Response
    {
        return $this->fiche($request, $this->bloc($request));
    }

    public function update(Request $request): Response
    {
        $bloc = $this->bloc($request);
        $nom = self::name($request->input('nom'));

        try {
            $illustration = $request->input('illustration_retirer') === '1'
                && $request->file('illustration_fichier') === null
                ? null
                : $this->covers->resolve($request, 'illustration_fichier', 'illustration');
        } catch (UploadRejected $exception) {
            return $this->fiche($request, $bloc, $exception->reason()->message(), 422);
        }

        if ($illustration !== null && $this->medias->findByIds([$illustration]) === []) {
            return $this->fiche($request, $bloc, 'Aucune image ne porte le numéro ' . $illustration . ' dans la médiathèque.', 422);
        }

        $this->blocks->update(
            $bloc->id,
            $nom === '' ? $bloc->name : $nom,
            $this->sanitizer->sanitizeJson($request->input('blocs_fr')),
            $this->sanitizer->sanitizeJson($request->input('blocs_en')),
            $this->chrome->now(),
            $illustration,
        );
        $this->chrome->audit()->record($this->chrome->currentUserId(), 'content_block.update', $request, 'content_block', $bloc->id);

        return RedirectResponse::to($request->basePath . '/admin/blocs/' . $bloc->id);
    }

    public function delete(Request $request): Response
    {
        $bloc = $this->bloc($request);

        // Placé dans l'accueil ou un template, il disparaît simplement de la
        // page : une clef block:{id} sans bloc n'est pas rendue.
        $this->blocks->delete($bloc->id, $this->chrome->now());
        $this->chrome->audit()->record($this->chrome->currentUserId(), 'content_block.delete', $request, 'content_block', $bloc->id);

        return RedirectResponse::to($request->basePath . '/admin/blocs');
    }

    private function fiche(Request $request, ContentBlock $bloc, ?string $erreur = null, int $status = 200): Response
    {
        return $this->chrome->page($request, 'admin/blocs/edition', [
            'titre' => 'Bloc',
            'bloc' => $bloc,
            'erreur' => $erreur,
        ], $status);
    }

    private function liste(Request $request, ?string $erreur = null, int $status = 200): Response
    {
        return $this->chrome->page($request, 'admin/blocs/index', [
            'titre' => 'Blocs',
            'blocs' => $this->shelf->all($request->basePath),
            'modeles' => $this->blockTypes->presets(),
            'erreur' => $erreur,
        ], $status);
    }

    private function bloc(Request $request): ContentBlock
    {
        $bloc = $this->blocks->find((int) $request->attribute('id'));

        if ($bloc === null) {
            throw new NotFoundException('Bloc inconnu.');
        }

        return $bloc;
    }

    private static function name(?string $raw): string
    {
        return mb_substr(trim((string) $raw), 0, self::NAME_MAX);
    }
}
