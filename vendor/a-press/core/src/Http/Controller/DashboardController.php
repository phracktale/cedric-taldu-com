<?php

declare(strict_types=1);

namespace APress\Core\Http\Controller;

use APress\Core\Content\ContentModel;
use APress\Core\Content\EntryStatus;
use APress\Core\Repository\PdoEntryRepository;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\Ui\AdminShell;
use APress\Core\Ui\DashboardPanel;

/**
 * Tableau de bord : pour chaque type, le nombre d'entrées et ce qui attend
 * une publication, puis les encarts des extensions.
 */
final class DashboardController
{
    /**
     * @param iterable<DashboardPanel> $panels
     */
    public function __construct(
        private readonly AdminShell $shell,
        private readonly ContentModel $model,
        private readonly PdoEntryRepository $entries,
        private readonly iterable $panels = [],
    ) {
    }

    public function show(Request $request): Response
    {
        $cards = [];
        foreach ($this->model->types() as $type) {
            $list = $type->single ? [] : $this->entries->list($type->name);
            $pending = count(array_filter($list, static fn ($e) => in_array($e->status(), [EntryStatus::Draft, EntryStatus::Changed], true)));
            $cards[] = ['type' => $type, 'total' => count($list), 'enAttente' => $pending];
        }

        $encarts = [];
        foreach ($this->panels as $source) {
            $panel = $source->panel($request);
            if ($panel !== null) {
                $encarts[] = $panel;
            }
        }

        return $this->shell->page($request, 'admin/dashboard', ['titre' => 'Tableau de bord', 'cartes' => $cards, 'encarts' => $encarts]);
    }
}
