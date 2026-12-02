<?php

namespace App\Twig;

use App\Service\UnitCatalog;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

final class LocalizationExtension
{
    #[AsTwigFilter('localized_number')]
    public function localizedNumber(int|float|string $value, string $locale, int $maximumFractionDigits = 2): string
    {
        if (!is_numeric($value)) {
            throw new \InvalidArgumentException('Only numeric values can be formatted.');
        }

        $formatter = new \NumberFormatter($locale, \NumberFormatter::DECIMAL);
        $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, $maximumFractionDigits);
        $formatter->setAttribute(\NumberFormatter::MIN_FRACTION_DIGITS, $maximumFractionDigits);
        $formatted = $formatter->format((float) $value);

        if (false === $formatted) {
            throw new \RuntimeException(sprintf('Unable to format a number for locale "%s".', $locale));
        }

        return $formatted;
    }

    #[AsTwigFilter('localized_currency')]
    public function localizedCurrency(int|float|string $value, string $locale, string $currency = 'EUR'): string
    {
        if (!is_numeric($value)) {
            throw new \InvalidArgumentException('Only numeric values can be formatted as currency.');
        }

        $formatter = new \NumberFormatter($locale, \NumberFormatter::CURRENCY);
        $formatted = $formatter->formatCurrency((float) $value, $currency);

        if (false === $formatted) {
            throw new \RuntimeException(sprintf('Unable to format currency for locale "%s".', $locale));
        }

        return $formatted;
    }

    #[AsTwigFunction('unit_symbol')]
    public function unitSymbol(?string $unit, string $unitSystem): string
    {
        return UnitCatalog::symbol($unit, $unitSystem);
    }

    #[AsTwigFunction('convert_units')]
    public function convertUnits(float|int $value, string $dimension, string $from, string $to): float
    {
        return UnitCatalog::convert((float) $value, $dimension, $from, $to);
    }

    #[AsTwigFunction('convert_rate_per_area')]
    public function convertRatePerArea(float|int $value, ?string $unit, string $from, string $to): float
    {
        return UnitCatalog::convertRatePerArea((float) $value, $unit, $from, $to);
    }

    #[AsTwigFunction('convert_unit_price')]
    public function convertUnitPrice(float|int|string $price, ?string $unit, string $from, string $to): float
    {
        if (!is_numeric($price)) {
            throw new \InvalidArgumentException('Only numeric prices can be converted.');
        }

        return UnitCatalog::convertUnitPrice((float) $price, $unit, $from, $to);
    }
}
