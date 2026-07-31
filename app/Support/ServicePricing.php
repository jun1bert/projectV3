<?php

namespace App\Support;

class ServicePricing
{
    private const MANUAL_PRICE_SERVICE_NAMES = [
        'Nail Art and Charms',
        'BIAB Overlay',
        'Hard Gel Overlay',
        'Soft Gel Extensions',
        'Removal Charges',
        'Lash Refill',
        'Warts Removal',
        'Weight Loss Program',
        'Mesoheal',
        'Rejuran I',
        'Rejuran S',
        'Luhilo',
        'Profhilo',
        'PDRN Exosomes',
    ];

    public static function usesQuantity(string $serviceName): bool
    {
        return preg_match('/\bper\s+([a-z0-9.]+(?:\s+[a-z0-9.]+)?)/i', $serviceName) === 1
            || preg_match('/\bbotox\b/i', $serviceName) === 1;
    }

    public static function usesManualPrice(string $serviceName): bool
    {
        return in_array($serviceName, self::MANUAL_PRICE_SERVICE_NAMES, true);
    }

    public static function isVariable(string $serviceName): bool
    {
        return self::usesQuantity($serviceName) || self::usesManualPrice($serviceName);
    }

    public static function quantityUnit(string $serviceName): string
    {
        if (preg_match('/\bper\s+([a-z0-9.]+(?:\s+[a-z0-9.]+)?)/i', $serviceName, $matches) === 1) {
            return trim($matches[1]);
        }

        if (preg_match('/\bbotox\b/i', $serviceName) === 1) {
            return 'unit';
        }

        return 'item';
    }
}
