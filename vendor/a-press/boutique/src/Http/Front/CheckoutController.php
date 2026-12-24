<?php

declare(strict_types=1);

namespace APress\Boutique\Http\Front;

use APress\Boutique\Domain\Exception\InvalidAddress;
use APress\Boutique\Domain\Order\Address;
use APress\Boutique\Domain\Order\OrderReference;
use APress\Boutique\Domain\Shipping\DeliveryEstimate;
use APress\Boutique\Domain\Shipping\HandDeliveryZone;
use APress\Boutique\Domain\Shipping\ShippingMethod;
use APress\Boutique\Domain\Shop\Cart;
use APress\Boutique\Domain\Shop\CartValuation;
use APress\Boutique\Domain\Shop\PricingPolicy;
use APress\Boutique\Repository\CartRepository;
use APress\Boutique\Repository\OrderRepository;
use APress\Boutique\Service\Account\MailingLists;
use APress\Boutique\Service\Payment\CheckoutOutcome;
use APress\Boutique\Service\Payment\CheckoutRequest;
use APress\Boutique\Service\Payment\CheckoutService;
use APress\Boutique\Service\Payment\ShippingPricer;
use APress\Boutique\Service\Shipping\CarrierRegistry;
use APress\Boutique\Service\Shipping\Geocoder;
use APress\Core\CookieFactory;
use APress\Core\Exception\NotFoundException;
use APress\Core\Front\Chrome;
use APress\Core\I18n\Locale;
use APress\Core\I18n\UrlGenerator;
use APress\Core\LoggerInterface;
use APress\Core\LogLevel;
use APress\Core\RedirectResponse;
use APress\Core\Repository\SettingRepository;
use APress\Core\Request;
use APress\Core\Response;
use APress\Core\View\View;
use APress\Galerie\Repository\ArtworkRepository;
use DateTimeImmutable;

/**
 * Tunnel de commande (03-boutique §3).
 *
 * Trois responsabilites : afficher le formulaire, le traiter, puis rendre la
 * page de retour apres paiement. Le controleur reste mince : tout le calcul —
 * revalidation, port, TVA, creation, reservation, session Stripe — vit dans
 * CheckoutService, en une transaction.
 *
 * Le controleur ne lit AUCUN montant du formulaire (03-boutique §8.1) : il n'en
 * recueille que l'identite, le mode de remise et l'adresse.
 */
final class CheckoutController
{
    private const COOKIE = CookieFactory::PREFIX . 'cart';

    /**
     * Champ appat : un robot le remplit, un humain ne le voit pas
     * (06-securite §6.1). Rempli -> rejet silencieux avec une reponse
     * d'apparence normale, pour ne pas informer le robot.
     */
    private const HONEYPOT = 'site_web';

    public function __construct(
        private readonly View $view,
        private readonly Chrome $chrome,
        private readonly CartRepository $carts,
        private readonly OrderRepository $orders,
        private readonly CheckoutService $checkout,
        private readonly UrlGenerator $url,
        private readonly LoggerInterface $logger,
        private readonly ShippingPricer $shipping,
        private readonly Geocoder $geocoder,
        private readonly SettingRepository $settings,
        private readonly CarrierRegistry $carriers,
        private readonly MailingLists $lists,
        private readonly ArtworkRepository $artworks,
    ) {
    }

    public function form(Request $request): Response
    {
        $locale = self::locale($request);
        $cart = $this->cart($request, $locale);

        $valuation = PricingPolicy::value($cart, $this->carts->catalogueFor($cart, new DateTimeImmutable()));

        // Un panier vide n'a rien a commander : on renvoie au panier plutot que
        // d'afficher un formulaire sans objet.
        if ($valuation->isEmpty()) {
            return $this->toCart($locale);
        }

        return Response::html($this->view->render(
            'front/checkout',
            $this->viewData($request, $locale, $valuation),
            layout: 'layouts/public',
        ));
    }

    public function submit(Request $request): Response
    {
        $locale = self::locale($request);

        // Honeypot : reponse d'apparence normale, aucune commande creee. On ne
        // dit pas au robot pourquoi rien ne s'est passe.
        if (($request->input(self::HONEYPOT) ?? '') !== '') {
            $this->logger->log(LogLevel::Warning, 'Commande rejetée (honeypot)', []);

            return $this->toCart($locale);
        }

        $method = ShippingMethod::tryFrom((string) $request->input('mode')) ?? ShippingMethod::Shipping;

        // Case CGV obligatoire (03-boutique §3, étape 2).
        if ($request->input('cgv') === null) {
            return $this->rejectForm($request, $locale, 'Vous devez accepter les conditions générales de vente.');
        }

        // Retrait interdit dès qu'un tirage Fine Art (à la demande) est au panier :
        // le prestataire l'expédie, il ne peut pas être remis en main propre. Un
        // original ou une édition limitée (traités à l'atelier) restent retirables.
        // ShippingPricer le refuse aussi côté calcul ; ce garde-fou donne un
        // message clair.
        if ($method === ShippingMethod::Pickup) {
            $valuation = PricingPolicy::value(
                $this->cart($request, $locale),
                $this->carts->catalogueFor($this->cart($request, $locale), new DateTimeImmutable()),
            );

            if (self::hasPrintOnDemand($valuation)) {
                return $this->rejectForm(
                    $request,
                    $locale,
                    'La remise en main propre n’est pas disponible pour les tirages Fine Art, '
                    . 'expédiés par notre imprimeur.',
                );
            }
        }

        try {
            $checkoutRequest = $this->buildRequest($request, $locale, $method);
        } catch (InvalidAddress $e) {
            return $this->rejectForm($request, $locale, 'Adresse de livraison incomplète ou invalide.');
        }

        // Remise en main propre (revue du 2026-09-24) : l'artiste se déplace,
        // frais offerts, DANS le rayon réglé autour de l'atelier. La distance est
        // mesurée côté serveur ; une adresse qu'on ne sait pas situer est refusée.
        if ($method === ShippingMethod::Pickup && $checkoutRequest->shippingAddress !== null) {
            $zone = HandDeliveryZone::fromSetting($this->settings->json(HandDeliveryZone::SETTING));

            if (!$zone->isConfigured()) {
                return $this->rejectForm(
                    $request,
                    $locale,
                    'La remise en main propre n’est pas proposée. Choisissez l’expédition.',
                );
            }

            $point = $this->geocoder->locate($checkoutRequest->shippingAddress);

            if ($point === null) {
                return $this->rejectForm(
                    $request,
                    $locale,
                    'Nous n’avons pas pu situer cette adresse pour la remise en main propre. '
                    . 'Vérifiez-la, choisissez l’expédition ou écrivez-nous.',
                );
            }

            if (!$zone->covers($point)) {
                return $this->rejectForm(
                    $request,
                    $locale,
                    sprintf(
                        'La remise en main propre est proposée dans un rayon de %d km autour de l’atelier (%s). '
                        . 'Pour cette adresse, choisissez l’expédition.',
                        $zone->radiusKm,
                        $zone->placeName,
                    ),
                );
            }
        }

        $cart = $this->cart($request, $locale);
        $result = $this->checkout->checkout($cart, $checkoutRequest, new DateTimeImmutable());

        // Newsletter (revue du 2026-09-24) : case facultative, non précochée ;
        // on n'abonne qu'une commande effectivement créée.
        if ($result->outcome === CheckoutOutcome::Redirect && $request->input('newsletter') !== null) {
            $this->lists->current()?->subscribe($checkoutRequest->customerEmail, $locale, 'checkout');
        }

        return match ($result->outcome) {
            // 303 vers Stripe : la seule issue qui quitte le site. L'URL vient
            // de la passerelle et son hote est verifie (RedirectResponse).
            CheckoutOutcome::Redirect => RedirectResponse::toExternal((string) $result->redirectUrl, 303),
            // Le panier a change ou ne couvre pas l'expedition : on y renvoie,
            // les messages seront affiches a l'arrivee.
            CheckoutOutcome::CartChanged,
            CheckoutOutcome::EmptyCart => $this->toCart($locale),
            // Port sur devis (constaté en production le 2026-10-20) : plus de
            // renvoi muet au panier — le tunnel dit pourquoi, et où écrire.
            CheckoutOutcome::ShippingOnRequest => $this->rejectForm($request, $locale, null, ['quoteRejected' => true]),
        };
    }

    public function confirmation(Request $request): Response
    {
        $locale = self::locale($request);
        $reference = $request->attribute('reference') ?? '';
        $token = (string) $request->query('t');

        // La reference vient de l'URL : findByReferenceAndToken la valide et
        // compare le jeton EN TEMPS CONSTANT. Sans jeton correct, la commande
        // reste introuvable — jamais un 403 qui confirmerait son existence.
        $order = $this->orders->findByReferenceAndToken($reference, $token);

        if ($order === null) {
            throw new NotFoundException('Commande introuvable.');
        }

        return Response::html($this->view->render('front/confirmation', [
            ...$this->chrome->base($request, $locale),
            'metaTitle' => 'Confirmation de commande',
            'order' => $order,
        ], layout: 'layouts/public'))
            // La page lit un etat qui evolue (le webhook peut suivre) : jamais
            // en cache, et jamais indexee.
            ->withHeader('Cache-Control', 'no-store, private')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    // ------------------------------------------------------------ assistance

    private function buildRequest(Request $request, Locale $locale, ShippingMethod $method): CheckoutRequest
    {
        $address = null;

        // La remise en main propre n'exige aucune adresse (03-boutique §4) :
        // on n'en construit pas, donc on n'en collecte pas (06-securite §9).
        if ($method->requiresAddress()) {
            $address = new Address(
                (string) $request->input('adresse'),
                self::optional($request->input('complement')),
                (string) $request->input('code_postal'),
                (string) $request->input('ville'),
                (string) ($request->input('pays') ?? 'FR'),
            );
        }

        // Address valide deja les CR/LF ; l'e-mail est confie a CheckoutService
        // via l'adresse ci-dessous. Le nom et l'e-mail sont nettoyes ici.
        $email = trim((string) $request->input('email'));

        if (strpbrk($email, "\r\n") !== false || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidAddress('E-mail invalide.');
        }

        return new CheckoutRequest(
            locale: $locale,
            customerName: self::header((string) $request->input('nom')),
            customerEmail: $email,
            customerPhone: self::optional($request->input('telephone')),
            shippingMethod: $method,
            shippingAddress: $address,
            billingAddress: null,
            customerNote: self::note($request->input('note')),
        );
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function rejectForm(Request $request, Locale $locale, ?string $message, array $extra = []): Response
    {
        $cart = $this->cart($request, $locale);
        $valuation = PricingPolicy::value($cart, $this->carts->catalogueFor($cart, new DateTimeImmutable()));

        return Response::html($this->view->render(
            'front/checkout',
            [...$this->viewData($request, $locale, $valuation), 'error' => $message, ...$extra],
            layout: 'layouts/public',
        ), 422);
    }

    /**
     * Données communes à l'affichage du tunnel : récapitulatif, port estimé,
     * total, fenêtre de réception.
     *
     * Ces montants sont AFFICHÉS pour éclairer l'acheteur ; ils ne servent
     * jamais à débiter. Le total réel est recalculé au paiement (03-boutique
     * §8.2). Le port dépend de la destination : on montre le tarif France par
     * défaut, ajusté ensuite selon le pays saisi.
     *
     * @return array<string, mixed>
     */
    private function viewData(Request $request, Locale $locale, CartValuation $valuation): array
    {
        // Estimation d'affichage : port France, mode expédition, en $live = false
        // — le forfait tient lieu de devis de l'imprimeur, sans appel réseau à chaque
        // affichage. Le port réel est chiffré au paiement (03-boutique §8.2).
        $quote = $this->shipping->price(
            $valuation->lines,
            ShippingMethod::Shipping,
            'FR',
            $valuation->subtotal,
            false,
        );

        // Total pour le mode par défaut (expédition). Null si le port est sur
        // devis : on ne compose pas un total qu'on ne connaît pas.
        $totalShipping = $quote->price === null ? null : $valuation->subtotal->plus($quote->price);

        [$deliveryFrom, $deliveryTo] = DeliveryEstimate::range(new DateTimeImmutable());
        $zone = HandDeliveryZone::fromSetting($this->settings->json(HandDeliveryZone::SETTING));

        return [
            ...$this->chrome->base($request, $locale),
            'metaTitle' => 'Commande',
            'localeSwitch' => $this->url->localeAlternates('checkout.form'),
            'valuation' => $valuation,
            'submitUrl' => $this->url->route('checkout.submit', ['locale' => $locale->value]),
            'honeypot' => self::HONEYPOT,
            'shippingPrice' => $quote->price,
            'shippingOnRequest' => $quote->isOnRequest(),
            'totalShipping' => $totalShipping,
            'deliveryFrom' => $deliveryFrom,
            'deliveryTo' => $deliveryTo,
            // La remise en main propre disparaît dès qu'une reproduction est au
            // panier : l'imprimeur l'expédie, elle ne peut pas être retirée.
            // Retours du 2026-09-25 : remise en main propre seulement avec une
            // édition rehaussée, et jamais avec un tirage expédié par le prestataire.
            'pickupAllowed' => $zone->isConfigured() && !self::hasPrintOnDemand($valuation) && array_filter(
                $valuation->lines,
                static fn ($line): bool => $line->item->isHandFinished(),
            ) !== [],
            'handDelivery' => ['place' => $zone->placeName, 'radius' => $zone->radiusKm],
            // Case d'abonnement : seulement si le site tient une liste.
            'mailingList' => $this->lists->current() !== null,
            'carrierName' => $this->carriers->default()->name(),
            // Œuvre hors gabarit au panier : livraison sur rendez-vous uniquement.
            'oversized' => array_filter(
                $valuation->lines,
                static fn ($line): bool => $line->item->isOversized,
            ) !== [],
            ...$this->shippingQuote($valuation, $locale),
        ];
    }

    /**
     * Œuvres dont le port est établi sur devis (2026-10-26) : leur titre, et le
     * formulaire de contact pré-rempli avec la première. Le tunnel le dit au
     * lieu d'offrir un paiement qui ne pourrait pas aboutir.
     *
     * @return array{quoteItems: list<string>, quoteContactUrl: string}
     */
    private function shippingQuote(CartValuation $valuation, Locale $locale): array
    {
        $lines = array_values(array_filter(
            $valuation->lines,
            static fn ($line): bool => $line->item->needsShippingQuote(),
        ));

        $contact = $this->url->route('contact.form', ['locale' => $locale->value]);
        $first = $lines === [] ? null : $this->artworks->findById($lines[0]->item->targetId);

        return [
            'quoteItems' => array_map(static fn ($line): string => $line->item->label, $lines),
            'quoteContactUrl' => $first === null ? $contact : $contact . '?oeuvre=' . rawurlencode($first->slug($locale)->value),
        ];
    }

    private static function hasPrintOnDemand(CartValuation $valuation): bool
    {
        foreach ($valuation->lines as $line) {
            if ($line->item->isPrintOnDemand()) {
                return true;
            }
        }

        return false;
    }

    private function cart(Request $request, Locale $locale): Cart
    {
        return $this->carts->open($request->cookie(self::COOKIE), $locale);
    }

    private function toCart(Locale $locale): Response
    {
        return RedirectResponse::to($this->url->route('cart.show', ['locale' => $locale->value]), 303);
    }

    private static function optional(?string $value): ?string
    {
        $value = $value === null ? '' : trim($value);

        return $value === '' ? null : self::header($value);
    }

    /** Un champ d'en-tete ne doit pas transporter de saut de ligne dans un e-mail. */
    private static function header(string $value): string
    {
        return trim(str_replace(["\r", "\n", "\0"], '', $value));
    }

    private static function note(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        // Champ de note borne a 500 caracteres (03-boutique §3, étape 2). Les
        // CR/LF sont admis dans le corps ; c'est un texte libre, pas un en-tete.
        return mb_substr(str_replace("\0", '', $value), 0, 500);
    }

    private static function locale(Request $request): Locale
    {
        return Locale::fromString($request->attribute('locale') ?? Locale::reference()->value);
    }
}
