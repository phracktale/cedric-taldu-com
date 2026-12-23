<?php

declare(strict_types=1);

namespace APress\Galerie\Site;

use APress\Core\Contact\ContactSubject;
use APress\Core\Contact\ContactSubjects;
use APress\Core\Exception\InvalidSlug;
use APress\Core\I18n\Locale;
use APress\Core\Request;
use APress\Core\Slug;
use APress\Galerie\Domain\Artwork;
use APress\Galerie\Repository\ArtworkRepository;

/**
 * Question sur une œuvre (02-front §4.6). Le bouton « Poser une question »
 * d'une fiche pointe, sans JavaScript, vers `/{locale}/contact?oeuvre={slug}`.
 */
final class ArtworkSubjects implements ContactSubjects
{
    private const PREFIX = 'artwork:';

    public function __construct(private readonly ArtworkRepository $artworks)
    {
    }

    public function fromRequest(Request $request, Locale $locale): ?ContactSubject
    {
        $demande = $request->isSafeMethod() ? $request->query('oeuvre') : $request->input('oeuvre');
        if ($demande === null || $demande === '') {
            return null;
        }

        try {
            $artwork = $this->artworks->findBySlug($locale, Slug::fromString($demande));
        } catch (InvalidSlug) {
            return null;
        }

        return $artwork === null ? null : self::subject($artwork, $locale);
    }

    public function find(string $ref): ?ContactSubject
    {
        $id = substr($ref, strlen(self::PREFIX));
        $artwork = str_starts_with($ref, self::PREFIX) && ctype_digit($id) ? $this->artworks->findById((int) $id) : null;

        return $artwork === null ? null : self::subject($artwork, Locale::Fr);
    }

    public function label(string $ref): ?string
    {
        return str_starts_with($ref, self::PREFIX) ? 'œuvre' : null;
    }

    private static function subject(Artwork $artwork, Locale $locale): ContactSubject
    {
        // Le slug de chaque langue : le sélecteur préserve l'œuvre.
        $parametres = [];
        foreach (Locale::cases() as $langue) {
            $parametres[$langue->value] = ['oeuvre' => $artwork->slug($langue)->value];
        }

        return new ContactSubject(
            self::PREFIX . $artwork->id,
            $artwork->title($locale),
            'Question sur une œuvre : ' . $artwork->title($locale),
            'Nouveau message — question sur une œuvre',
            '/admin/oeuvres/' . $artwork->id,
            $parametres,
            ['artwork' => $artwork, 'artworkSlug' => $artwork->slug($locale)->value],
        );
    }
}
