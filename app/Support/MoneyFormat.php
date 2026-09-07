<?php

namespace App\Support;

class MoneyFormat
{
    /**
     * Format a cost amount without forcing 2-decimal rounding (trims trailing zeros).
     */
    public static function cost(float|int|string|null $amount, int $maxDecimals = 4): string
    {
        $value = (float) ($amount ?? 0);

        return rtrim(rtrim(number_format($value, $maxDecimals, '.', ','), '0'), '.');
    }

    /**
     * Format ledger/journal amounts with 3-decimal precision (e.g. 1270.585).
     */
    public static function amount(float|int|string|null $amount, int $decimals = 3): string
    {
        return number_format((float) ($amount ?? 0), $decimals, '.', ',');
    }

    /**
     * Split a monetary total across N parts without rounding drift.
     * Remainder cents/mills are applied to the last part.
     *
     * @return list<float>
     */
    public static function splitAmount(float $total, int $parts, int $precision = 3): array
    {
        if ($parts < 1) {
            return [];
        }

        if ($parts === 1) {
            return [round($total, $precision)];
        }

        $factor = 10 ** $precision;
        $totalUnits = (int) round($total * $factor);
        $baseUnits = intdiv($totalUnits, $parts);
        $remainderUnits = $totalUnits - ($baseUnits * $parts);

        $amounts = [];
        for ($i = 0; $i < $parts; $i++) {
            $units = $baseUnits + ($i === $parts - 1 ? $remainderUnits : 0);
            $amounts[] = $units / $factor;
        }

        return $amounts;
    }
}
