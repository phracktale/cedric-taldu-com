<?php

declare(strict_types=1);

namespace APress\Core\Editorial;

use APress\Core\Composition\CompositionSanitizer;
use APress\Core\Composition\TemplateNotFound;
use APress\Core\Composition\TemplateRepository;
use APress\Core\Repository\RevisionRepository;
use DateTimeImmutable;

/**
 * Enregistre une template en gardant l'état remplacé dans l'historique, comme
 * tout contenu du site (demande du 2026-09-30).
 */
final class TemplateEditor
{
    public function __construct(
        private readonly TemplateRepository $templates,
        private readonly CompositionSanitizer $sanitizer,
        private readonly RevisionRepository $revisions,
    ) {
    }

    /**
     * @param array<mixed> $composition arbre de blocs, validé ici
     * @param string       $action      update | restore
     */
    public function save(int $id, string $title, array $composition, ?int $userId, DateTimeImmutable $now, string $action = 'update'): void
    {
        $avant = $this->templates->find($id) ?? throw new TemplateNotFound('Template inconnue.');
        $composition = $this->sanitizer->sanitize($avant->kind, $composition);

        // Refusée si la template est archivée : rien n'entre alors dans l'historique.
        $this->templates->update($id, $title, $composition, $now);

        if ($avant->title === $title && $avant->composition == $composition) {
            return;
        }

        $this->revisions->record(
            'template',
            (string) $id,
            $avant->title,
            $action,
            ['title' => $avant->title, 'composition' => $avant->composition],
            $userId,
            $now,
        );
    }
}
