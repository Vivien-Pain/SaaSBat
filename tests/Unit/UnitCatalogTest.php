<?php

namespace App\Tests\Unit;

use App\Service\UnitCatalog;
use App\Twig\LocalizationExtension;
use PHPUnit\Framework\TestCase;

final class UnitCatalogTest extends TestCase
{
    public function testUnitConversionsAndLegacyUnits(): void
    {
        self::assertEqualsWithDelta(10.76391, UnitCatalog::convert(1, 'area', 'metric', 'imperial'), 0.00001);
        self::assertEqualsWithDelta(1.02408, UnitCatalog::convertRatePerArea(5, 'kg', 'metric', 'imperial'), 0.0001);

        $imperialQuantity = UnitCatalog::convert(1, 'area', 'metric', 'imperial');
        $imperialPrice = UnitCatalog::convertUnitPrice(10, 'area', 'metric', 'imperial');
        self::assertEqualsWithDelta(10, $imperialQuantity * $imperialPrice, 0.00001);

        self::assertSame('area', UnitCatalog::normalize('m²'));
        self::assertSame('lb', UnitCatalog::symbol('weight', 'imperial'));

        $extension = new LocalizationExtension();
        self::assertSame('1,234.50', $extension->localizedNumber(1234.5, 'en', 2));
        self::assertSame('1.234,50', $extension->localizedNumber(1234.5, 'es', 2));
        self::assertStringContainsString('€', $extension->localizedCurrency(1234.5, 'fr'));
    }
}
