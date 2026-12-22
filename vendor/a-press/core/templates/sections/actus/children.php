<?php

/**
 * Liste des actus : image à la une, date, titre, extrait, lieu de l'exposition.
 * Pagination par lien, fonctionnelle sans JavaScript.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\Media\Media;
use APress\Core\Editorial\Post;
use APress\Core\I18n\Locale;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var list<Post> $posts */
$posts = $data['posts'];
/** @var array<int, Media> $medias */
$medias = is_array($data['medias'] ?? null) ? $data['medias'] : [];
/** @var callable(string): string $articleUrl */
$articleUrl = $data['articleUrl'];
$page = is_int($data['pageNumber'] ?? null) ? $data['pageNumber'] : 1;
$pages = is_int($data['pages'] ?? null) ? $data['pages'] : 1;
?>
<?php /* « actus-page », non « actus » : cette dernière est la bande beige de la
         section de l'accueil (compte rendu client du 2026-10-12). */ ?>
<div class="wrap actus-page">
  <?php if ($posts === []) : ?>
    <p class="actus-vide"><?= $t('blog.empty') ?></p>
  <?php else : ?>
    <ul class="actus-liste">
      <?php foreach ($posts as $post) : ?>
        <?php
        $lien = $articleUrl($post->slug($locale)->value);
        $couverture = $post->coverMediaId === null ? null : ($medias[$post->coverMediaId] ?? null);
        // Exposition : sa période (demande du 2026-09-30) ; sinon la date de publication.
        $dateTexte = null;
        if ($post->eventDate !== null) {
            $dateTexte = datePeriode($post->eventDate, $post->eventEndDate, $locale);
        } elseif ($post->publishedAt !== null) {
            $dateTexte = dateLong($post->publishedAt, $locale);
        }
        ?>
        <li class="actu">
          <a class="actu-lien" href="<?= attr($lien) ?>">
            <div class="actu-visuel">
              <?= $partial('partials/picture', [
                  'media' => $couverture,
                  'locale' => $locale,
                  'sizes' => '(max-width: 760px) 100vw, 33vw',
                  'label' => $post->title($locale),
              ]) ?>
            </div>
            <div class="actu-texte">
              <?php if ($dateTexte !== null) : ?>
                <p class="actu-date"><?= e($dateTexte) ?></p>
              <?php endif; ?>
              <h2 class="actu-titre"><?= e($post->title($locale)) ?></h2>
              <?php if ($post->isEvent() && $post->eventPlace !== null) : ?>
                <p class="actu-lieu"><?= e($post->eventPlace) ?></p>
              <?php endif; ?>
              <?php if ($post->excerpt($locale) !== null) : ?>
                <p class="actu-extrait"><?= e((string) $post->excerpt($locale)) ?></p>
              <?php endif; ?>
            </div>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>

    <?php if ($pages > 1) : ?>
      <nav class="pagination" aria-label="<?= $t('blog.pages') ?>">
        <?php if ($page > 1) : ?>
          <a rel="prev" href="?page=<?= attr($page - 1) ?>"><?= $t('blog.previous') ?></a>
        <?php endif; ?>
        <span class="pagination-etat"><?= e($page) ?> / <?= e($pages) ?></span>
        <?php if ($page < $pages) : ?>
          <a rel="next" href="?page=<?= attr($page + 1) ?>"><?= $t('blog.next') ?></a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</div>
