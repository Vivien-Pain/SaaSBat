<?php

namespace App\Service;

final class UnitCatalog
{
    private const UNITS = [
        'length' => [
            'symbol' => ['metric' => 'm', 'imperial' => 'ft'],
            'label' => ['fr' => 'Mètre', 'en' => 'Meter', 'es' => 'Metro'],
            'imperialFactor' => 0.3048,
        ],
        'area' => [
            'symbol' => ['metric' => 'm²', 'imperial' => 'sq ft'],
            'label' => ['fr' => 'Mètre carré', 'en' => 'Square meter', 'es' => 'Metro cuadrado'],
            'imperialFactor' => 0.09290304,
        ],
        'volume' => [
            'symbol' => ['metric' => 'L', 'imperial' => 'gal'],
            'label' => ['fr' => 'Litre', 'en' => 'Liter', 'es' => 'Litro'],
            'imperialFactor' => 3.785411784,
        ],
        'weight' => [
            'symbol' => ['metric' => 'kg', 'imperial' => 'lb'],
            'label' => ['fr' => 'Kilogramme', 'en' => 'Kilogram', 'es' => 'Kilogramo'],
            'imperialFactor' => 0.45359237,
        ],
        'piece' => [
            'symbol' => ['metric' => 'unit', 'imperial' => 'pc'],
            'label' => ['fr' => 'Unité', 'en' => 'Piece', 'es' => 'Unidad'],
            'imperialFactor' => 1.0,
        ],
    ];

    private const LEGACY_UNITS = [
        'm' => 'length',
        'meter' => 'length',
        'metre' => 'length',
        'ft' => 'length',
        'foot' => 'length',
        'feet' => 'length',
        'm²' => 'area',
        'm2' => 'area',
        'sq m' => 'area',
        'sq ft' => 'area',
        'ft²' => 'area',
        'ft2' => 'area',
        'l' => 'volume',
        'liter' => 'volume',
        'litre' => 'volume',
        'gal' => 'volume',
        'gallon' => 'volume',
        'kg' => 'weight',
        'kilogram' => 'weight',
        'lb' => 'weight',
        'lbs' => 'weight',
        'unit' => 'piece',
        'unité' => 'piece',
        'unite' => 'piece',
        'piece' => 'piece',
        'pc' => 'piece',
        'pcs' => 'piece',
        'ea' => 'piece',
    ];

    /**
     * @return array<string, string>
     */
    public function choices(string $locale, ?string $currentUnit = null): array
    {
        $choices = [];
        foreach (self::UNITS as $id => $unit) {
            $choices[$unit['label'][$locale] ?? $unit['label']['fr']] = $id;
        }

        if (null !== $currentUnit && null === self::normalize($currentUnit)) {
            $choices[$currentUnit] = $currentUnit;
        }

        return $choices;
    }

    public function label(string $unit, string $locale): string
    {
        $id = self::normalize($unit);
        if (null === $id) {
            return $unit;
        }

        return self::UNITS[$id]['label'][$locale] ?? self::UNITS[$id]['label']['fr'];
    }

    public static function symbol(?string $unit, string $unitSystem): string
    {
        if (null === $unit) {
            return '';
        }

        $id = self::normalize($unit);
        if (null === $id) {
            return $unit;
        }

        self::assertUnitSystem($unitSystem);

        return self::UNITS[$id]['symbol'][$unitSystem];
    }

    public static function normalize(?string $unit): ?string
    {
        if (null === $unit) {
            return null;
        }

        $value = strtolower(trim($unit));
        $value = strtr($value, ['É' => 'é', 'È' => 'è', 'Ê' => 'ê']);
        if (isset(self::UNITS[$value])) {
            return $value;
        }

        return self::LEGACY_UNITS[$value] ?? null;
    }

    public static function convert(float $value, string $dimension, string $from, string $to): float
    {
        self::assertUnitSystem($from);
        self::assertUnitSystem($to);

        if (!isset(self::UNITS[$dimension])) {
            throw new \InvalidArgumentException(sprintf('Unknown unit dimension "%s".', $dimension));
        }

        $metricValue = 'metric' === $from
            ? $value
            : $value * self::UNITS[$dimension]['imperialFactor'];

        return 'metric' === $to
            ? $metricValue
            : $metricValue / self::UNITS[$dimension]['imperialFactor'];
    }

    public static function convertRatePerArea(float $value, ?string $unit, string $from, string $to): float
    {
        self::assertUnitSystem($from);
        self::assertUnitSystem($to);

        $unitId = self::normalize($unit);
        $unitFactor = null === $unitId ? 1.0 : self::UNITS[$unitId]['imperialFactor'];
        $fromAreaFactor = 'metric' === $from ? 1.0 : self::UNITS['area']['imperialFactor'];
        $toAreaFactor = 'metric' === $to ? 1.0 : self::UNITS['area']['imperialFactor'];
        $fromUnitFactor = 'metric' === $from ? 1.0 : $unitFactor;
        $toUnitFactor = 'metric' === $to ? 1.0 : $unitFactor;

        return $value * ($fromUnitFactor / $fromAreaFactor) * ($toAreaFactor / $toUnitFactor);
    }

    public static function convertUnitPrice(float $price, ?string $unit, string $from, string $to): float
    {
        self::assertUnitSystem($from);
        self::assertUnitSystem($to);

        $unitId = self::normalize($unit);
        $imperialFactor = null === $unitId ? 1.0 : self::UNITS[$unitId]['imperialFactor'];
        $fromFactor = 'metric' === $from ? 1.0 : $imperialFactor;
        $toFactor = 'metric' === $to ? 1.0 : $imperialFactor;

        return $price * ($toFactor / $fromFactor);
    }

    private static function assertUnitSystem(string $unitSystem): void
    {
        if (!in_array($unitSystem, ['metric', 'imperial'], true)) {
            throw new \InvalidArgumentException(sprintf('Unknown unit system "%s".', $unitSystem));
        }
    }
}
