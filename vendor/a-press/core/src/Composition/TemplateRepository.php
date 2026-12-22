<?php

declare(strict_types=1);

namespace APress\Core\Composition;

use DateTimeImmutable;

/**
 * Templates du site. Toute action sur une template absente lève TemplateNotFound,
 * et toute action que son état interdit, TemplateLocked.
 */
interface TemplateRepository
{
    /**
     * Templates proposées au choix, les livrées d'origine en tête.
     *
     * @return list<Template>
     */
    public function active(): array;

    /**
     * @return list<Template>
     */
    public function archived(): array;

    public function find(int $id): ?Template;

    /**
     * Template livrée adoptée à la création d'une page de ce type.
     */
    public function defaultFor(TemplateKind $kind): Template;

    /**
     * @param list<array<string, mixed>> $composition
     */
    public function create(string $title, TemplateKind $kind, array $composition, DateTimeImmutable $now): int;

    /**
     * @param list<array<string, mixed>> $composition
     */
    public function update(int $id, string $title, array $composition, DateTimeImmutable $now): void;

    public function archive(int $id, DateTimeImmutable $now): void;

    public function restore(int $id, DateTimeImmutable $now): void;

    public function delete(int $id): void;
}
