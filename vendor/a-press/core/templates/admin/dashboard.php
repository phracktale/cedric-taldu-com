<?php

/**
 * @var array<string, mixed>              $data
 * @var APress\Core\Ui\UrlBuilder          $url
 * @var class-string<APress\Core\Ui\Html> $h
 * @var callable                          $partial
 */

declare(strict_types=1);

use APress\Core\Content\ContentType;

/** @var list<array{type: ContentType, total: int, enAttente: int}> $cartes */
$cartes = is_array($data['cartes'] ?? null) ? $data['cartes'] : [];
/** @var list<array{template: string, data: array<string, mixed>}> $encarts */
$encarts = is_array($data['encarts'] ?? null) ? $data['encarts'] : [];
?>
<h1>Tableau de bord</h1>
<?php if ($cartes === [] && $encarts === []) : ?>
<p>Commencez par <a href="<?= $h::attr($url->admin('global')) ?>">l’identité du site</a>,
    puis <a href="<?= $h::attr($url->admin('pages')) ?>">ses pages</a> et <a href="<?= $h::attr($url->admin('menu')) ?>">son menu</a>.</p>
<?php endif; ?>
<div class="cartes">
    <?php foreach ($cartes as $carte) : ?>
    <a class="carte postbox" href="<?= $h::attr($url->admin('contenu/' . $carte['type']->name)) ?>">
        <strong><?= $h::e($carte['type']->label) ?></strong>
        <?php if (!$carte['type']->single) : ?>
        <span><?= $h::e($carte['total']) ?> entrée(s)<?= $h::e($carte['enAttente'] > 0 ? ' — ' . $carte['enAttente'] . ' à publier' : '') ?></span>
        <?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>
<?php foreach ($encarts as $encart) : ?>
<?= $partial($encart['template'], $encart['data']) ?>
<?php endforeach; ?>
