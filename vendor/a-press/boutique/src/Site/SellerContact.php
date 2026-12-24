<?php

declare(strict_types=1);

namespace APress\Boutique\Site;

use APress\Boutique\Domain\Order\SellerIdentity;
use APress\Core\Contact\ContactDetails;
use APress\Core\Repository\SettingRepository;

/** Coordonnées réglées dans Boutique › Facturation, à défaut des variables ARTIST_*. */
final class SellerContact implements ContactDetails
{
    public function __construct(private readonly SettingRepository $settings)
    {
    }

    public function contactDetails(): array
    {
        $seller = SellerIdentity::fromSetting($this->settings->json(SellerIdentity::SETTING));

        return ['name' => $seller->name, 'email' => $seller->email];
    }
}
