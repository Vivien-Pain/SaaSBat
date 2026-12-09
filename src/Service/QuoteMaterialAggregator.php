<?php

namespace App\Service;

use App\Entity\Quote;

final class QuoteMaterialAggregator
{
    /**
     * @return list<array{name: string, unit: string, quantity: float, unit_price: float, total: float}>
     */
    public function aggregate(Quote $quote): array
    {
        $aggregated = [];

        foreach ($quote->getQuoteLines() as $line) {
            foreach ($line->getMaterialsSnapshot() as $item) {
                $name = (string) ($item['name'] ?? '');
                $unit = (string) ($item['unit'] ?? '');
                $key = $name.'|'.$unit;

                if (!isset($aggregated[$key])) {
                    $aggregated[$key] = [
                        'name' => $name,
                        'unit' => $unit,
                        'quantity' => 0.0,
                        'unit_price' => (float) ($item['unit_price'] ?? 0.0),
                        'total' => 0.0,
                    ];
                }

                $aggregated[$key]['quantity'] += (float) ($item['quantity'] ?? 0.0);
                $aggregated[$key]['total'] += (float) ($item['total'] ?? 0.0);
            }
        }

        return array_values($aggregated);
    }
}
