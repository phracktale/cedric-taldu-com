<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller;

use APress\Core\Exception\NotFoundException;
use APress\Core\RedirectResponse;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Rule;
use APress\Core\Validator;
use APress\Core\I18n\Locale;
use APress\Core\Repository\MediaAdminRepository;
use APress\Core\Media\CropRegion;
use APress\Core\Exception\UploadRejected;
use APress\Core\I18n\UrlGenerator;
use APress\Core\Media\MediaStore;
use APress\Core\Media\Media;
use APress\Core\Media\MediaPanels;
use APress\Core\Media\MediaUsage;
use APress\Core\Media\MediaUsageProvider;
use APress\Core\Ui\AdminPages;
use InvalidArgumentException;

/**
 * Mediatheque (04-back-office §7).
 *
 * Le televersement multiple par glisser-deposer est une AMELIORATION (§12) : ce
 * controleur accepte un formulaire ordinaire a champ multiple, et fonctionne
 * sans une ligne de JavaScript.
 *
 * Toute la securite du televersement vit dans MediaStore et UploadValidator
 * (06-securite §5). Ici, on traduit un refus en message francais et on le
 * journalise — « Journalisation des evenements de securite : [...] uploads
 * refuses » (§10).
 */
final class MediaController
{
    private const PAR_PAGE = 48;

    /** Images proposées par le sélecteur de l'éditeur de blocs. */
    private const CHOIX = 120;

    public function __construct(
        private readonly AdminPages $chrome,
        private readonly MediaAdminRepository $medias,
        private readonly MediaStore $store,
        private readonly Validator $validator,
        private readonly UrlGenerator $url,
        private readonly MediaUsageProvider $usages,
        private readonly MediaPanels $panels,
    ) {
    }

    public function index(Request $request): Response
    {
        return $this->page($request);
    }

    /**
     * Liste JSON des images récentes pour le sélecteur de l'éditeur de blocs
     * (revue du 2026-09-24) : identifiant, libellé, vignette de 320 px.
     */
    public function picker(Request $request): Response
    {
        $liste = [];

        foreach ($this->medias->findRecent(self::CHOIX) as $media) {
            $id = (int) $media['id'];
            $alt = $this->medias->translationsOf($id)['fr']['alt'] ?? '';
            $liste[] = [
                'id' => $id,
                'label' => $alt !== '' ? $alt : (string) $media['public_basename'],
                'thumb' => $this->url->media($media['public_basename'] . '-320.jpg'),
            ];
        }

        return Response::json(['medias' => $liste]);
    }

    public function upload(Request $request): Response
    {
        $fichiers = $request->files('images');

        if ($fichiers === []) {
            return $this->page($request, erreur: 'Aucun fichier n’a été reçu.', status: 422);
        }

        $ajoutes = 0;
        $doublons = 0;
        $refus = [];

        foreach ($fichiers as $fichier) {
            try {
                $resultat = $this->store->store($fichier);

                if ($resultat->wasDuplicate) {
                    $doublons++;
                    continue;
                }

                $ajoutes++;
                $this->chrome->audit()->record(
                    $this->userId(),
                    'media.upload',
                    $request,
                    'media',
                    $resultat->id,
                );
            } catch (UploadRejected $exception) {
                // Le nom affiche est celui du client, echappe par le gabarit.
                // Le journal, lui, recoit le MOTIF technique et jamais le nom.
                $refus[] = ['nom' => $fichier->clientName, 'motif' => $exception->reason()->message()];

                $this->chrome->audit()->record(
                    $this->userId(),
                    'media.upload_rejected',
                    $request,
                    meta: ['motif' => $exception->reason()->value],
                );
            }
        }

        return $this->page(
            $request,
            succes: $this->resume($ajoutes, $doublons),
            refus: $refus,
            status: $refus === [] ? 200 : 422,
        );
    }

    /**
     * Fiche d'edition d'une image (04-back-office §7).
     *
     * Page a part entiere, donc utilisable sans JavaScript : le module admin.js
     * la replie en panneau et y greffe le recadrage, mais texte alternatif,
     * legende, copyright, point focal et remplacement s'y font sans lui (§12).
     */
    public function edit(Request $request): Response
    {
        return $this->editPage($request, $this->media($request), succes: $this->flash($request));
    }

    /**
     * Textes alternatifs et legendes (par langue), copyright, point focal.
     */
    public function update(Request $request): Response
    {
        $media = $this->media($request);

        $regles = ['copyright' => Rule::text(190, required: false)];

        foreach (Locale::cases() as $locale) {
            $regles['alt_' . $locale->value] = Rule::text(255, required: false);
            $regles['caption_' . $locale->value] = Rule::text(255, required: false);
        }

        $saisie = $this->validator->validate($request->post, $regles);

        $this->medias->replaceTranslations((int) $media['id'], $this->translations($saisie));
        $this->medias->updateCopyright((int) $media['id'], self::texteOuNull($saisie['copyright'] ?? null));

        $this->medias->updateFocalPoint(
            (int) $media['id'],
            self::pourcentage($request->input('focal_x')),
            self::pourcentage($request->input('focal_y')),
        );

        $this->chrome->audit()->record($this->userId(), 'media.update', $request, 'media', (int) $media['id']);

        return RedirectResponse::to($request->basePath . '/admin/medias/' . (int) $media['id'] . '?maj=1');
    }

    /**
     * Remplace l'image par un nouveau televersement, sans changer sa place.
     */
    public function replace(Request $request): Response
    {
        $media = $this->media($request);
        $fichier = $request->file('image');

        if ($fichier === null) {
            return $this->editPage($request, $media, erreur: 'Aucun fichier n’a été reçu.', status: 422);
        }

        try {
            $this->store->replace((int) $media['id'], $fichier);
        } catch (UploadRejected $exception) {
            $this->chrome->audit()->record(
                $this->userId(),
                'media.replace_rejected',
                $request,
                'media',
                (int) $media['id'],
                ['motif' => $exception->reason()->value],
            );

            return $this->editPage(
                $request,
                $this->media($request),
                erreur: $exception->reason()->message(),
                status: 422,
            );
        }

        $this->chrome->audit()->record($this->userId(), 'media.replace', $request, 'media', (int) $media['id']);

        return RedirectResponse::to($request->basePath . '/admin/medias/' . (int) $media['id'] . '?remplace=1');
    }

    /**
     * Recadre l'image existante d'apres une zone exprimee en fractions.
     */
    public function crop(Request $request): Response
    {
        $media = $this->media($request);
        $region = $this->region($request);

        if ($region === null) {
            return $this->editPage($request, $media, erreur: 'La zone de recadrage est invalide.', status: 422);
        }

        try {
            $this->store->crop((int) $media['id'], $region);
        } catch (UploadRejected $exception) {
            return $this->editPage(
                $request,
                $this->media($request),
                erreur: $exception->reason()->message(),
                status: 422,
            );
        }

        $this->chrome->audit()->record($this->userId(), 'media.crop', $request, 'media', (int) $media['id']);

        return RedirectResponse::to($request->basePath . '/admin/medias/' . (int) $media['id'] . '?recadre=1');
    }

    /**
     * Annule les recadrages : l'original mis de côté reprend sa place.
     */
    public function restoreOriginal(Request $request): Response
    {
        $media = $this->media($request);

        try {
            $this->store->restoreOriginal((int) $media['id']);
        } catch (UploadRejected $exception) {
            return $this->editPage($request, $media, erreur: $exception->reason()->message(), status: 422);
        }

        $this->chrome->audit()->record($this->userId(), 'media.restore', $request, 'media', (int) $media['id']);

        return RedirectResponse::to($request->basePath . '/admin/medias/' . (int) $media['id']);
    }

    public function delete(Request $request): Response
    {
        $media = $this->media($request);
        // 04-back-office §7 : « Suppression refusee si le media est utilise. »
        // Tout usage compte, blocs et accueil compris (retour client du 2026-09-29).
        if ($this->usages->usagesOf((int) $media['id']) !== []) {
            return $this->page(
                $request,
                erreur: 'Cette image est utilisée : retirez-la d’abord des endroits listés sous « Utilisée par ».',
                status: 409,
            );
        }

        $this->store->remove((int) $media['id']);
        $this->chrome->audit()->record($this->userId(), 'media.delete', $request, 'media', (int) $media['id']);

        return RedirectResponse::to($request->basePath . '/admin/medias');
    }

    // -------------------------------------------------------------- interne

    /**
     * @param list<array{nom: string, motif: string}> $refus
     */
    private function page(
        Request $request,
        ?string $succes = null,
        ?string $erreur = null,
        array $refus = [],
        int $status = 200,
    ): Response {
        $medias = $this->medias->findRecent(self::PAR_PAGE);
        return $this->chrome->page($request, 'admin/medias/index', [
            'titre' => 'Médiathèque',
            'medias' => array_map(fn (array $media): array => [
                ...$media,
                'vignette' => $this->url->media($media['public_basename'] . '-320.jpg'),
            ], $medias),
            'usages' => $this->usages->countsFor(array_map(static fn (array $m): int => (int) $m['id'], $medias)),
            'total' => $this->medias->countAll(),
            'panneaux' => $this->panels->forIndex($request),
            'succes' => $succes,
            'erreur' => $erreur,
            'refus' => $refus,
        ], $status);
    }

    /**
     * @param array<string, mixed> $media
     */
    private function editPage(
        Request $request,
        array $media,
        ?string $succes = null,
        ?string $erreur = null,
        int $status = 200,
    ): Response {
        $id = (int) $media['id'];

        return $this->chrome->page($request, 'admin/medias/edition', [
            'titre' => 'Modifier une image',
            'media' => $media,
            'traductions' => $this->medias->translationsOf($id),
            'apercu' => $this->url->media($media['public_basename'] . '-' . self::largeurApercu((int) $media['width']) . '.jpg'),
            // Chaque usage nommé, avec l'écran où le retirer.
            'usages' => array_map(static fn (MediaUsage $usage): array => [
                'label' => $usage->label,
                'url' => $request->basePath . $usage->adminPath,
            ], $this->usages->usagesOf($id)),
            'panneaux' => $this->panels->forMedia($request, $media),
            'succes' => $succes,
            'erreur' => $erreur,
        ], $status);
    }

    /**
     * Plus grand dérivé sous 1600 px : un aperçu net sans charger l'original.
     * Media::availableWidths() garantit au moins le dérivé de 320 px.
     */
    private static function largeurApercu(int $largeur): int
    {
        $apercu = 320;
        foreach (Media::WIDTHS as $candidat) {
            if ($candidat <= min($largeur, 1600)) {
                $apercu = $candidat;
            }
        }

        return $apercu;
    }

    /**
     * Traductions a ecrire : une ligne par langue qui porte du texte, la langue
     * de reference etant toujours conservee pour ne pas perdre le media.
     *
     * @param  array<string, mixed> $saisie
     * @return array<string, array{alt: string, caption: string|null}>
     */
    private function translations(array $saisie): array
    {
        $translations = [];

        foreach (Locale::cases() as $locale) {
            $alt = self::texteOuNull($saisie['alt_' . $locale->value] ?? null);
            $caption = self::texteOuNull($saisie['caption_' . $locale->value] ?? null);

            if ($alt === null && $caption === null) {
                continue;
            }

            $translations[$locale->value] = ['alt' => $alt ?? '', 'caption' => $caption];
        }

        if (!isset($translations[Locale::reference()->value])) {
            $translations[Locale::reference()->value] = ['alt' => '', 'caption' => null];
        }

        return $translations;
    }

    /**
     * Zone de recadrage, ou null si l'entree est incoherente.
     *
     * Aucune valeur du client n'est utilisee telle quelle : les fractions sont
     * validees par CropRegion, qui refuse ce qui sort de l'image, et c'est le
     * serveur seul qui les convertira en pixels (autorite serveur, CLAUDE.md).
     */
    private function region(Request $request): ?CropRegion
    {
        $fractions = [];

        foreach (['x', 'y', 'w', 'h'] as $clef) {
            $valeur = $request->input('crop_' . $clef);

            if ($valeur === null || !is_numeric($valeur)) {
                return null;
            }

            $fractions[$clef] = (float) $valeur;
        }

        try {
            return CropRegion::fromFractions($fractions['x'], $fractions['y'], $fractions['w'], $fractions['h']);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /**
     * Message de confirmation apres une redirection PRG.
     */
    private function flash(Request $request): ?string
    {
        return match (true) {
            $request->query('maj') !== null => 'Les informations ont été enregistrées.',
            $request->query('remplace') !== null => 'L’image a été remplacée.',
            $request->query('recadre') !== null => 'L’image a été recadrée.',
            default => null,
        };
    }

    private static function texteOuNull(mixed $valeur): ?string
    {
        if (!is_string($valeur)) {
            return null;
        }

        $valeur = trim($valeur);

        return $valeur === '' ? null : $valeur;
    }

    /**
     * @return array<string, mixed>
     */
    private function media(Request $request): array
    {
        $id = $request->attribute('id');

        // L'identifiant vient du chemin et a deja passe Route::ID, mais le
        // controleur ne s'appuie pas sur cette garantie : il la revalide.
        $media = ctype_digit((string) $id) ? $this->medias->findById((int) $id) : null;

        return $media ?? throw new NotFoundException('Média introuvable.');
    }

    private function userId(): ?int
    {
        return $this->chrome->currentUserId();
    }

    private function resume(int $ajoutes, int $doublons): ?string
    {
        $parties = [];

        if ($ajoutes > 0) {
            $parties[] = $ajoutes === 1 ? '1 image ajoutée' : $ajoutes . ' images ajoutées';
        }

        if ($doublons > 0) {
            // L'artiste doit savoir que l'image etait DEJA la, sinon il croit
            // avoir echoue et recommence.
            $parties[] = $doublons === 1
                ? '1 image était déjà dans la médiathèque'
                : $doublons . ' images étaient déjà dans la médiathèque';
        }

        return $parties === [] ? null : ucfirst(implode(', ', $parties)) . '.';
    }

    /**
     * Point focal : un pourcentage entier, ou rien.
     */
    private static function pourcentage(?string $valeur): ?int
    {
        if ($valeur === null || !ctype_digit($valeur)) {
            return null;
        }

        $nombre = (int) $valeur;

        return $nombre <= 100 ? $nombre : null;
    }
}
