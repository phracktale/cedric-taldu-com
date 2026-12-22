<?php

/**
 * Titre de la page contact, et ce que le formulaire vient de répondre.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use App\Domain\Catalog\Artwork;
use App\Domain\Editorial\Page;
use APress\Core\I18n\Locale;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var Artwork|null $artwork */
$artwork = $data['artwork'] ?? null;
$sent = ($data['sent'] ?? false) === true;
/** @var string|null $error */
$error = is_string($data['error'] ?? null) ? $data['error'] : null;

/** @var Page $page */
$page = $data['page'];
?>
<h1><?= e($page->title($locale)) ?></h1>

<?php if ($sent) : ?>
  <p class="contact-succes" role="status">
    <?= $t('contact.success') ?>
  </p>
<?php endif; ?>

<?php if ($artwork !== null) : ?>
  <p class="contact-oeuvre">
    <?= $t('contact.about_artwork') ?>
    <strong><?= e($artwork->title($locale)) ?></strong>
  </p>
<?php endif; ?>

<?php if ($error !== null) : ?>
  <p class="contact-erreur" role="alert"><?= e($error) ?></p>
<?php endif; ?>
