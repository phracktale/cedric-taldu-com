<?php

/**
 * Tunnel de commande (03-boutique §3, étape 2).
 *
 * Un seul écran, trois sections : coordonnées, livraison (mode + tarif +
 * adresse), récapitulatif (montants, réception estimée, paiement). AUCUN champ
 * de prix : les montants affichés sont indicatifs, recalculés côté serveur au
 * paiement (§8.2). Le champ appât `site_web` est masqué hors écran, jamais en
 * display:none seul, avec aria-hidden + tabindex=-1 (06-securite §6.1).
 *
 * @var array<string, mixed>          $data
 * @var APress\Core\I18n\UrlGenerator $url
 * @var callable                      $t libellé traduit, déjà échappé
 * @var callable                      $partial
 */

declare(strict_types=1);

use APress\Core\I18n\Locale;
use APress\Core\Money;
use APress\Boutique\Domain\Shop\CartValuation;

/** @var Locale $locale */
$locale = $data['locale'];
/** @var CartValuation $valuation */
$valuation = $data['valuation'];
/** @var string $submitUrl */
$submitUrl = $data['submitUrl'];
/** @var string $honeypot */
$honeypot = $data['honeypot'];
/** @var string $csrfToken */
$csrfToken = is_string($data['csrfToken'] ?? null) ? $data['csrfToken'] : '';
/** @var string|null $error */
$error = is_string($data['error'] ?? null) ? $data['error'] : null;
// Port sur devis (2026-10-26) : envoi refusé, et œuvres concernées.
$quoteRejected = ($data['quoteRejected'] ?? false) === true;
/** @var list<string> $quoteItems */
$quoteItems = is_array($data['quoteItems'] ?? null) ? $data['quoteItems'] : [];
$quoteContactUrl = is_string($data['quoteContactUrl'] ?? null) ? $data['quoteContactUrl'] : '';

/** @var Money|null $shippingPrice */
$shippingPrice = $data['shippingPrice'] ?? null;
$shippingOnRequest = ($data['shippingOnRequest'] ?? false) === true;
/** @var Money|null $totalShipping */
$totalShipping = $data['totalShipping'] ?? null;
// Retrait masqué dès qu'une reproduction est au panier (expédiée par l'imprimeur).
$pickupAllowed = ($data['pickupAllowed'] ?? true) === true;
// Zone de remise en main propre réglée en back-office (lieu, rayon).
/** @var array{place: string, radius: int} $zoneRemise */
$zoneRemise = is_array($data['handDelivery'] ?? null) ? $data['handDelivery'] : ['place' => '', 'radius' => 0];
// Œuvre hors gabarit au panier : livraison sur rendez-vous uniquement.
$horsGabarit = ($data['oversized'] ?? false) === true;
// Transporteur par défaut (revue du 2026-09-24) : Colissimo.
$transporteur = is_string($data['carrierName'] ?? null) ? $data['carrierName'] : '';
/** @var DateTimeImmutable $deliveryFrom */
$deliveryFrom = $data['deliveryFrom'];
/** @var DateTimeImmutable $deliveryTo */
$deliveryTo = $data['deliveryTo'];

$cgvUrl = $url->route('page.terms', ['locale' => $locale->value]);
// Version PDF des CGV, par langue (réglage shop.terms_pdf), si elle existe.
$cgvPdf = ($data['termsPdf'] ?? null) instanceof APress\Boutique\Domain\Order\TermsPdf ? $data['termsPdf']->path($locale) : null;
$cgvPdfUrl = $cgvPdf === null ? null : $url->asset($cgvPdf);

// Montants affichés, par mode de remise. L'expédition peut être « sur devis »
// quand le poids est inconnu : on ne compose alors aucun total.
$estFr = $locale === Locale::Fr;
$shippingText = $shippingOnRequest ? $t('checkout.on_request') : money($shippingPrice, $locale);
$totalShippingText = $totalShipping === null ? $t('checkout.on_request') : money($totalShipping, $locale);
$pickupText = $t('checkout.travel_free');
$totalPickupText = money($valuation->subtotal, $locale);

// Fenêtre de réception, formatée dans la langue de la page.
$mois = $estFr
    ? [1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril', 5 => 'mai', 6 => 'juin',
        7 => 'juillet', 8 => 'août', 9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre']
    : [1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
        7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'];
$jour = static function (DateTimeImmutable $d) use ($mois, $estFr): string {
    $n = (int) $d->format('j');
    $m = $mois[(int) $d->format('n')];

    return $estFr ? $n . ' ' . $m : $m . ' ' . $n;
};
?>
<div class="commande">
  <div class="wrap">
    <h1><?= $t('checkout.title') ?></h1>

    <?php if ($quoteRejected) : ?>
      <p class="commande-erreur" role="alert"><?= $t('checkout.quote_rejected') ?></p>
    <?php endif; ?>
    <?php if ($error !== null) : ?>
      <p class="commande-erreur" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= attr($submitUrl) ?>" class="commande-form" data-commande>
      <input type="hidden" name="_token" value="<?= attr($csrfToken) ?>">

      <?php // Champ appât : positionné hors écran, jamais atteignable au clavier. ?>
      <div aria-hidden="true" class="pot-de-miel" tabindex="-1">
        <label for="<?= attr($honeypot) ?>"><?= $t('form.do_not_fill') ?></label>
        <input type="text" id="<?= attr($honeypot) ?>" name="<?= attr($honeypot) ?>"
               tabindex="-1" autocomplete="off">
      </div>

      <?php // Étapes 1 et 2 en une seule colonne : le bilan occupe l'autre sans étirer leurs rangées. ?>
      <div class="commande-etapes">
      <!-- 1 — Coordonnées -->
      <section class="commande-section">
        <h2><span class="commande-num">1</span> <?= $t('checkout.your_details') ?></h2>
        <label for="nom"><?= $t('checkout.name') ?></label>
        <input type="text" id="nom" name="nom" required maxlength="160">

        <label for="email"><?= $t('checkout.email') ?></label>
        <input type="email" id="email" name="email" required maxlength="190">

        <label for="telephone"><?= $t('checkout.phone') ?></label>
        <input type="tel" id="telephone" name="telephone" maxlength="40">
      </section>

      <!-- 2 — Livraison -->
      <section class="commande-section">
        <h2><span class="commande-num">2</span> <?= $t('checkout.delivery') ?></h2>

        <?php if (!$horsGabarit && !$pickupAllowed) : ?>
        <?php // Retours du 2026-09-25 : sans hors gabarit ni édition rehaussée, l'œuvre
              // s'expédie ; pas de choix de mode, seulement l'adresse. ?>
        <input type="hidden" name="mode" value="shipping">
        <p class="commande-mode-unique">
          <span class="commande-mode-nom"><?= $t('checkout.shipping', ['carrier' => $transporteur]) ?></span>
          <span class="commande-mode-prix"><?= e($shippingText) ?></span>
        </p>
        <?php else : ?>
        <div class="commande-modes">
          <?php if ($horsGabarit) : ?>
          <?php // Œuvre hors gabarit (revue du 2026-09-24) : ni expédition ni remise automatique. ?>
          <label class="commande-mode">
            <input type="radio" name="mode" value="appointment" checked
                   data-prix="<?= attr($t('checkout.appointment_price')) ?>" data-total="<?= attr($totalPickupText) ?>" data-mode="appointment">
            <span class="commande-mode-nom"><?= $t('checkout.appointment') ?></span>
            <span class="commande-mode-prix"><?= $t('checkout.appointment_price') ?></span>
          </label>
          <?php else : ?>
          <label class="commande-mode">
            <input type="radio" name="mode" value="shipping" checked
                   data-prix="<?= attr($shippingText) ?>" data-total="<?= attr($totalShippingText) ?>" data-mode="shipping">
            <span class="commande-mode-nom"><?= $t('checkout.shipping', ['carrier' => $transporteur]) ?></span>
            <span class="commande-mode-prix"><?= e($shippingText) ?></span>
          </label>
          <?php endif; ?>
          <?php if ($pickupAllowed && !$horsGabarit) : ?>
          <label class="commande-mode">
            <input type="radio" name="mode" value="pickup"
                   data-prix="<?= attr($pickupText) ?>" data-total="<?= attr($totalPickupText) ?>" data-mode="pickup">
            <span class="commande-mode-nom"><?= $t('checkout.pickup', $zoneRemise) ?></span>
            <span class="commande-mode-prix"><?= e($pickupText) ?></span>
          </label>
          <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="commande-adresse" data-commande-adresse<?php if ($horsGabarit) : ?> hidden<?php endif; ?>>
          <label for="adresse"><?= $t('checkout.address') ?></label>
          <input type="text" id="adresse" name="adresse" maxlength="190">

          <label for="complement"><?= $t('checkout.address_line2') ?></label>
          <input type="text" id="complement" name="complement" maxlength="190">

          <div class="commande-ligne">
            <span class="champ">
              <label for="code_postal"><?= $t('checkout.postal_code') ?></label>
              <input type="text" id="code_postal" name="code_postal" maxlength="16">
            </span>
            <span class="champ champ--large">
              <label for="ville"><?= $t('checkout.city') ?></label>
              <input type="text" id="ville" name="ville" maxlength="120">
            </span>
            <span class="champ">
              <label for="pays"><?= $t('checkout.country') ?></label>
              <input type="text" id="pays" name="pays" value="FR" maxlength="2">
            </span>
          </div>
          <p class="champ-aide"><?= $t('checkout.shipping_note') ?></p>
        </div>
      </section>

      </div>

      <!-- 3 — Récapitulatif et paiement -->
      <section class="commande-section commande-bilan">
        <h2><span class="commande-num">3</span> <?= $t('checkout.summary') ?></h2>

        <ul class="commande-lignes">
          <?php foreach ($valuation->lines as $line) : ?>
            <li>
              <span><?= e($line->item->label) ?> × <?= e($line->quantity) ?></span>
              <span><?= e(money($line->total, $locale)) ?></span>
            </li>
          <?php endforeach; ?>
        </ul>

        <?php // 2026-10-28 : tirages imprimés pour le client, annoncés avant le paiement. ?>
        <?php
        $sansRetractation = [];
        foreach ($valuation->lines as $line) {
            if ($line->item->noWithdrawal) {
                $sansRetractation[] = $line->item->label;
            }
        }
        ?>
        <?php if ($sansRetractation !== []) : ?>
        <p class="commande-retractation" role="note"><?= $t('checkout.no_withdrawal', ['items' => implode(', ', $sansRetractation)]) ?></p>
        <?php endif; ?>

        <p class="commande-detail">
          <span><?= $t('cart.subtotal') ?></span>
          <span><?= e(money($valuation->subtotal, $locale)) ?></span>
        </p>
        <p class="commande-detail">
          <span><?= $t('checkout.shipping_cost') ?></span>
          <span data-recap-port><?php if ($horsGabarit) : ?><?= $t('checkout.appointment_price') ?><?php else : ?><?= e($shippingText) ?><?php endif; ?></span>
        </p>
        <p class="commande-total">
          <span><?= $t('checkout.total') ?></span>
          <span data-recap-total><?php if ($horsGabarit) : ?><?= e($totalPickupText) ?><?php else : ?><?= e($totalShippingText) ?><?php endif; ?></span>
        </p>

        <?php if ($horsGabarit) : ?>
        <p class="commande-reception"><?= $t('checkout.appointment_notice') ?></p>
        <?php endif; ?>
        <p class="commande-reception" data-quand-expedition<?php if ($horsGabarit) : ?> hidden<?php endif; ?>><?= $t('checkout.delivery_estimate', ['from' => $jour($deliveryFrom), 'to' => $jour($deliveryTo)]) ?></p>
        <p class="commande-reception" data-quand-retrait hidden><?= $t('checkout.pickup_notice', $zoneRemise) ?></p>

        <label for="note"><?= $t('checkout.note') ?></label>
        <textarea id="note" name="note" maxlength="500" rows="3"></textarea>

        <label class="commande-cgv">
          <input type="checkbox" name="cgv" value="on" required>
          <span>
            <?= $t('checkout.accept_terms') ?>
            <a href="<?= attr($cgvUrl) ?>"><?= $t('checkout.read') ?></a>
            <?php if ($cgvPdfUrl !== null) : ?>
            <a href="<?= attr($cgvPdfUrl) ?>" target="_blank" rel="noopener"><?= $t('checkout.pdf') ?></a>
            <?php endif; ?>
            <?php // Revue du 2026-09-24 : la commande renvoie aussi à la politique de confidentialité. ?>
            <?= $t('checkout.privacy') ?>
            <a href="<?= attr($url->route('page.privacy', ['locale' => $locale->value])) ?>"><?= $t('checkout.privacy_link') ?></a>
          </span>
        </label>

        <?php if (($data['mailingList'] ?? false) === true) : ?>
        <label class="commande-cgv">
          <input type="checkbox" name="newsletter" value="1">
          <span><?= $t('newsletter.consent') ?></span>
        </label>
        <?php endif; ?>

        <p class="commande-paiement"><?= $t('checkout.payment_secure') ?> Visa · Mastercard · CB.</p>

        <?php // Port sur devis : pas de paiement en ligne, un message à l'atelier. ?>
        <?php if ($quoteItems !== [] && !$horsGabarit) : ?>
        <div class="commande-devis" role="status">
          <p><?= $t('checkout.quote_required', ['oeuvre' => implode(', ', $quoteItems)]) ?></p>
          <p><a class="btn btn-plein" href="<?= attr($quoteContactUrl) ?>"><?= $t('checkout.quote_contact') ?></a></p>
        </div>
        <?php else : ?>
        <button type="submit" class="btn btn-plein commande-payer">
          <?= $t('checkout.pay') ?><span data-recap-bouton> — <?= e($totalShippingText) ?></span>
        </button>
        <?php endif; ?>
      </section>
    </form>
  </div>
</div>
