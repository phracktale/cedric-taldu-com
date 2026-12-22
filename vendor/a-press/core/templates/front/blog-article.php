<?php

/**
 * Une actu (02-front §6) : une page rangée sous Actus.
 *
 * @var array<string, mixed> $data
 * @var callable             $partial
 */

declare(strict_types=1);

?>
<article class="wrap article">
  <?= $partial('partials/composition', ['page' => $data, 'classe' => 'article-corps article-corps--blocs']) ?>
</article>
