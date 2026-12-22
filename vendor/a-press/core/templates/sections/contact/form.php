<?php

/**
 * Section « Formulaire » du modèle « Contact » (retours du 2026-09-25).
 *
 * Reçoit les données de la page entière ; l'ordre et la présence des
 * sections viennent du modèle composé en back-office. Voir front/contact.
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\I18n\Locale;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var string $submitUrl */
$submitUrl = $data['submitUrl'];
/** @var string $honeypot */
$honeypot = $data['honeypot'];
/** @var string $timestampField */
$timestampField = $data['timestampField'];
/** @var string $timestamp */
$timestamp = $data['timestamp'];
/** @var array<string, string> $sujetChamps champs cachés de l'élément concerné */
$sujetChamps = is_array($data['sujetChamps'] ?? null) ? $data['sujetChamps'] : [];
/** @var array<string, string> $cases cases facultatives d'une extension : nom → clef de libellé */
$cases = is_array($data['contactCases'] ?? null) ? $data['contactCases'] : [];
$sent = ($data['sent'] ?? false) === true;
/** @var string|null $error */
$error = is_string($data['error'] ?? null) ? $data['error'] : null;
/** @var array<string, string> $errors */
$errors = is_array($data['errors'] ?? null) ? $data['errors'] : [];
/** @var array<string, string> $values */
$values = is_array($data['values'] ?? null) ? $data['values'] : [];
/** @var string $csrfToken */
$csrfToken = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';

$contenu = ($data['contactPage'] ?? null) instanceof APress\Core\Contact\ContactPage ? $data['contactPage'] : null;
$coordonnees = $contenu !== null && $contenu->hasCoordinates();
?>
<?php // Coordonnées en vis-à-vis du formulaire (retour client du 2026-09-29). ?>
<?php if ($coordonnees) : ?>
<div class="contact-colonnes">
<?php endif; ?>
<form method="post" action="<?= attr($submitUrl) ?>" class="contact-form">
  <input type="hidden" name="_token" value="<?= attr($csrfToken) ?>">
  <input type="hidden" name="<?= attr($timestampField) ?>" value="<?= attr($timestamp) ?>">
  <?php foreach ($sujetChamps as $nomChamp => $valeurChamp) : ?>
    <input type="hidden" name="<?= attr($nomChamp) ?>" value="<?= attr($valeurChamp) ?>">
  <?php endforeach; ?>

  <?php // Champ appât : hors écran, jamais atteignable au clavier. ?>
  <div aria-hidden="true" class="pot-de-miel" tabindex="-1">
    <label for="<?= attr($honeypot) ?>"><?= $t('form.do_not_fill') ?></label>
    <input type="text" id="<?= attr($honeypot) ?>" name="<?= attr($honeypot) ?>"
           tabindex="-1" autocomplete="off">
  </div>

  <label for="nom"><?= $t('contact.name') ?></label>
  <input type="text" id="nom" name="nom" required maxlength="160"
         value="<?= attr($values['nom'] ?? '') ?>">
  <?php if (isset($errors['nom'])) : ?>
    <span class="champ-erreur" role="alert"><?= e($errors['nom']) ?></span>
  <?php endif; ?>

  <label for="email"><?= $t('contact.email') ?></label>
  <input type="email" id="email" name="email" required maxlength="190"
         value="<?= attr($values['email'] ?? '') ?>">
  <?php if (isset($errors['email'])) : ?>
    <span class="champ-erreur" role="alert"><?= e($errors['email']) ?></span>
  <?php endif; ?>

  <label for="message"><?= $t('contact.message') ?></label>
  <textarea id="message" name="message" required maxlength="3000" rows="8"><?= e($values['message'] ?? '') ?></textarea>
  <?php if (isset($errors['message'])) : ?>
    <span class="champ-erreur" role="alert"><?= e($errors['message']) ?></span>
  <?php endif; ?>

  <?php // Revue du 2026-09-24 : consentement explicite ; cases facultatives jamais précochées. ?>
  <label class="case">
    <input type="checkbox" name="rgpd" value="1" required>
    <span>
      <?= $t('contact.consent') ?>
      <a href="<?= attr($url->route('page.privacy', ['locale' => $locale->value])) ?>"><?= $t('contact.learn_more') ?></a>
    </span>
  </label>
  <?php if (isset($errors['rgpd'])) : ?>
    <span class="champ-erreur" role="alert"><?= e($errors['rgpd']) ?></span>
  <?php endif; ?>

  <?php foreach ($cases as $nomCase => $libelleCase) : ?>
  <label class="case">
    <input type="checkbox" name="<?= attr($nomCase) ?>" value="1">
    <span><?= $t($libelleCase) ?></span>
  </label>
  <?php endforeach; ?>

  <button type="submit" class="btn btn-plein">
    <?= $t('contact.send') ?>
  </button>
</form>
<?php if ($coordonnees) : ?>
<aside class="contact-coordonnees" aria-label="<?= attr($t('contact.coordinates')) ?>">
  <h2><?= $t('contact.coordinates') ?></h2>
  <?php if ($contenu->addressLines() !== []) : ?>
  <p class="contact-adresse"><?php foreach ($contenu->addressLines() as $i => $ligne) : ?><?php if ($i > 0) : ?><br>
<?php endif; ?><?= e($ligne) ?><?php endforeach; ?></p>
  <?php endif; ?>
  <?php if ($contenu->phone !== '') : ?>
  <p class="contact-telephone"><a href="<?= attr($contenu->phoneHref()) ?>"><?= e($contenu->phone) ?></a></p>
  <?php endif; ?>
  <?php if ($contenu->email !== '') : ?>
  <p class="contact-courriel"><a href="mailto:<?= attr($contenu->email) ?>"><?= e($contenu->email) ?></a></p>
  <?php endif; ?>
</aside>
</div>
<?php endif; ?>
