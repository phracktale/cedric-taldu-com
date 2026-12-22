<?php

declare(strict_types=1);

namespace APress\Core\Composition;

use DateTimeImmutable;

/**
 * Template de page : un titre, un type de page et une composition.
 *
 * Une template livrée avec A-Press porte un code : elle se modifie, mais ne
 * s'archive ni ne se supprime. Archivée, une template sort du choix et passe en
 * lecture seule ; elle se restaure, ou se supprime définitivement.
 */
final class Template
{
    /**
     * @param list<string> $composition clefs de sections et de blocs (`block:{id}`), dans l'ordre
     */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly TemplateKind $kind,
        public readonly array $composition,
        public readonly ?string $code = null,
        public readonly ?DateTimeImmutable $archivedAt = null,
    ) {
    }

    public function isBuiltin(): bool
    {
        return $this->code !== null;
    }

    public function isArchived(): bool
    {
        return $this->archivedAt !== null;
    }

    public function assertEditable(): void
    {
        if ($this->isArchived()) {
            throw new TemplateLocked('Une template archivée est en lecture seule : restaurez-la pour la modifier.');
        }
    }

    public function assertArchivable(): void
    {
        if ($this->isBuiltin()) {
            throw new TemplateLocked('Une template livrée d’origine ne s’archive pas.');
        }
    }

    public function assertDeletable(): void
    {
        $this->assertArchivable();

        if (!$this->isArchived()) {
            throw new TemplateLocked('Archivez la template avant de la supprimer.');
        }
    }
}
