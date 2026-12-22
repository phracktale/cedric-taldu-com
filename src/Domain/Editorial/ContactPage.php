<?php

declare(strict_types=1);

namespace App\Domain\Editorial;

/**
 * Coordonnées de l'artiste (retour client du 2026-09-29, point 13) : adresse,
 * téléphone et e-mail, affichés en vis-à-vis du formulaire et au bas du menu
 * mobile. Réglage `contact.page`, édité dans la page Contact ; le titre et
 * l'introduction sont ceux de la page (spec 12, lot T5).
 */
final class ContactPage
{
    public const SETTING = 'contact.page';

    private function __construct(
        public readonly string $address,
        public readonly string $phone,
        public readonly string $email,
    ) {
    }

    /**
     * @param array<mixed> $stored
     */
    public static function fromStored(array $stored): self
    {
        $texte = static fn (mixed $v, int $max): string => is_string($v) ? mb_substr(trim($v), 0, $max) : '';
        $commun = is_array($stored['common'] ?? null) ? $stored['common'] : [];
        $email = $texte($commun['email'] ?? null, 190);

        return new self(
            $texte($commun['address'] ?? null, 400),
            $texte($commun['phone'] ?? null, 40),
            filter_var($email, FILTER_VALIDATE_EMAIL) === false ? '' : $email,
        );
    }

    /**
     * @param array<string, string|null> $input
     * @return array{0: self, 1: list<string>}
     */
    public static function fromForm(array $input): array
    {
        $valeur = static fn (string $cle): string => trim((string) ($input[$cle] ?? ''));
        $erreurs = [];

        $email = $valeur('email');
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $erreurs[] = 'Adresse e-mail invalide.';
        }

        $telephone = $valeur('telephone');
        if ($telephone !== '' && preg_match('/^\+?[0-9 .()-]{6,30}$/D', $telephone) !== 1) {
            $erreurs[] = 'Numéro de téléphone invalide (chiffres, espaces, points, tirets, + en tête).';
        }

        $page = self::fromStored([
            'common' => ['address' => str_replace("\r\n", "\n", $valeur('adresse')), 'phone' => $telephone, 'email' => $email],
        ]);

        return [$page, $erreurs];
    }

    public function hasCoordinates(): bool
    {
        return $this->address !== '' || $this->phone !== '' || $this->email !== '';
    }

    /**
     * Lignes de l'adresse, pour un rendu ligne par ligne échappé.
     *
     * @return list<string>
     */
    public function addressLines(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", $this->address)), static fn (string $l): bool => $l !== ''));
    }

    /**
     * Lien tel: au format international ; un numéro français « 06… » devient
     * « +336… ».
     */
    public function phoneHref(): string
    {
        $chiffres = (string) preg_replace('/[^0-9+]/', '', $this->phone);

        if (str_starts_with($chiffres, '0') && strlen($chiffres) === 10) {
            $chiffres = '+33' . substr($chiffres, 1);
        }

        return 'tel:' . $chiffres;
    }

    /**
     * @return array{common: array{address: string, phone: string, email: string}}
     */
    public function toArray(): array
    {
        return ['common' => ['address' => $this->address, 'phone' => $this->phone, 'email' => $this->email]];
    }
}
