<?php

namespace App\Services;

class QuoteCalculator
{
    /**
     * @param  list<array{description:string,quantity:float|int|string,unit_price:float|int|string}>  $items
     * @return array{items:list<array<string,mixed>>,subtotal:float,discount_total:float,tax_total:float,grand_total:float}
     */
    public function calculate(array $items, float $discountTotal = 0, float $taxRate = 0): array
    {
        $normalized = [];
        $subtotal = 0.0;

        foreach ($items as $item) {
            $qty = round((float) ($item['quantity'] ?? 0), 2);
            $price = round((float) ($item['unit_price'] ?? 0), 2);
            $line = round($qty * $price, 2);
            $subtotal += $line;
            $normalized[] = [
                'description' => (string) ($item['description'] ?? ''),
                'quantity' => $qty,
                'unit_price' => $price,
                'line_total' => $line,
            ];
        }

        $subtotal = round($subtotal, 2);
        $discountTotal = round(max(0, $discountTotal), 2);
        $taxable = max(0, $subtotal - $discountTotal);
        $taxTotal = round($taxable * max(0, $taxRate), 2);
        $grand = round($taxable + $taxTotal, 2);

        return [
            'items' => $normalized,
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'tax_total' => $taxTotal,
            'grand_total' => $grand,
        ];
    }
}
