<?php

declare(strict_types=1);

namespace Tests\Support;

use APress\Core\Response;

/**
 * Les actus sont des pages rangées sous Actus (spec 12, lot T5) : on crée la
 * page, puis on enregistre sa fiche, comme l'artiste.
 */
trait ActusAdmin
{
    /**
     * @param  array<string, string> $champs
     * @return Response celle de l'enregistrement de la fiche
     */
    protected function creerActu(array $champs): Response
    {
        $creation = $this->postAvecJeton('/cedric-taldu/admin/pages', [
            'titre_fr' => $champs['titre_fr'], 'type' => 'page', 'parent' => (string) $this->idDePage('news'),
        ]);
        $this->assertSame(302, $creation->status);

        return $this->postAvecJeton($this->ficheActu($this->derniereActu()), $champs);
    }

    protected function ficheActu(int $id): string
    {
        return '/cedric-taldu/admin/pages/' . $id;
    }

    protected function derniereActu(): int
    {
        $statement = $this->pdo->prepare('SELECT MAX(id) FROM pages WHERE parent_id = :news');
        $statement->execute(['news' => $this->idDePage('news')]);

        return (int) $statement->fetchColumn();
    }

    protected function idDePage(string $code): int
    {
        $statement = $this->pdo->prepare('SELECT id FROM pages WHERE code = :code');
        $statement->execute(['code' => $code]);
        $id = $statement->fetchColumn();
        $this->assertNotFalse($id, 'Page absente : ' . $code);

        return (int) $id;
    }

    /**
     * Compose une page à code fixe depuis sa fiche.
     *
     * @param list<array<string, mixed>> $noeuds
     */
    protected function composer(string $code, array $noeuds, string $titre = 'Page'): Response
    {
        return $this->postAvecJeton('/cedric-taldu/admin/pages/' . $this->idDePage($code), [
            'titre_fr' => $titre, 'blocs_fr' => json_encode($noeuds, JSON_THROW_ON_ERROR),
        ]);
    }
}
