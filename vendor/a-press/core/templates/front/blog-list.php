<?php

/**
 * Actus (02-front §6) : la page `news`, dont la section « Pages de la rubrique »
 * est la liste paginée des actus.
 *
 * @var array<string, mixed> $data
 * @var callable             $partial
 */

declare(strict_types=1);

?>
<?= $partial('partials/composition', [
    'page' => $data,
    'classe' => 'bloc-place',
    'large' => true,
    'cadrees' => ['header', 'children'],
]) ?>
