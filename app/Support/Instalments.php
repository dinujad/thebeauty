<?php

namespace App\Support;

/**
 * "Pay in 3" services (Koko, Mintpay) shown next to prices.
 */
class Instalments
{
    public const COUNT = 3;

    /**
     * The amount of one instalment for the given price.
     */
    public static function amount(float $price): float
    {
        return round($price / self::COUNT, 2);
    }

    /**
     * The services that are configured and switched on in the admin settings.
     *
     * @return list<array{name: string, logo: string, width: int, height: int}>
     */
    public static function providers(): array
    {
        return array_values(array_filter([
            KokoGateway::isAvailable() ? ['name' => 'Koko', 'logo' => 'koko.png', 'width' => 200, 'height' => 63] : null,
            MintpayGateway::isAvailable() ? ['name' => 'Mintpay', 'logo' => 'mintpay.png', 'width' => 290, 'height' => 77] : null,
        ]));
    }
}
