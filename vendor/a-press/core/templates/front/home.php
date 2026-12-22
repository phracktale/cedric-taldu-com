<?php

/**
 * Accueil : la page `home`, composée de blocs (02-front-public §2, spec 12).
 *
 * Pas de cadre commun : chaque module porte sa largeur.
 *
 * @var array<string, mixed> $data
 * @var callable             $partial
 */

declare(strict_types=1);

?>
<?= $partial('partials/composition', ['page' => $data, 'classe' => 'bloc-place', 'large' => true]) ?>
