<?php

/**
 * Une page du site, d'après sa composition (spec 12, lot T4).
 *
 * @var array<string, mixed> $data
 * @var callable             $partial
 */

declare(strict_types=1);

?>
<article class="wrap page-editoriale">
  <?= $partial('partials/composition', ['page' => $data, 'classe' => 'page-corps page-corps--blocs']) ?>
</article>
