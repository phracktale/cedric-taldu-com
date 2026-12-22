<?php

declare(strict_types=1);

namespace APress\Core\Contact;

/**
 * Ce dont parle un message de contact : une œuvre, un produit…
 */
final class ContactSubject
{
    /**
     * @param string                               $ref        référence stockée (« artwork:12 »)
     * @param string                               $title      nom de l'élément
     * @param string                               $subject    objet du message, composé côté serveur
     * @param string                               $mailSubject objet de la notification
     * @param string|null                          $adminPath  sa fiche en back-office
     * @param array<string, array<string, string>> $parameters paramètres de l'adresse du formulaire, par langue
     * @param array<string, mixed>                 $data       données ajoutées au gabarit du formulaire
     */
    public function __construct(
        public readonly string $ref,
        public readonly string $title,
        public readonly string $subject,
        public readonly string $mailSubject,
        public readonly ?string $adminPath = null,
        public readonly array $parameters = [],
        public readonly array $data = [],
    ) {
    }
}
