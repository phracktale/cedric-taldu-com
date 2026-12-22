<?php

/**
 * Contact (02-front §6), général ou rattaché à une œuvre : la page `contact`.
 *
 * @var array<string, mixed> $data
 * @var callable             $partial
 */

declare(strict_types=1);

?>
<div class="wrap contact">
  <?= $partial('partials/composition', ['page' => $data, 'classe' => 'bloc-place']) ?>
</div>
