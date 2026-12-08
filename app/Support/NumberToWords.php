<?php

namespace App\Support;

/** Converts amounts to Indian-style words (Lakh / Crore). */
class NumberToWords
{
    protected static array $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve',
        'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];

    protected static array $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function rupees(float $amount): string
    {
        $amount = round($amount, 2);
        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);
        $words = $rupees > 0 ? static::convert($rupees).' Rupees' : 'Zero Rupees';
        if ($paise > 0) {
            $words .= ' and '.static::convert($paise).' Paise';
        }

        return $words.' Only';
    }

    public static function convert(int $n): string
    {
        if ($n < 20) {
            return static::$ones[$n];
        }
        if ($n < 100) {
            return trim(static::$tens[intdiv($n, 10)].' '.static::$ones[$n % 10]);
        }
        if ($n < 1000) {
            return trim(static::$ones[intdiv($n, 100)].' Hundred '.static::convert($n % 100));
        }
        if ($n < 100000) {
            return trim(static::convert(intdiv($n, 1000)).' Thousand '.static::convert($n % 1000));
        }
        if ($n < 10000000) {
            return trim(static::convert(intdiv($n, 100000)).' Lakh '.static::convert($n % 100000));
        }

        return trim(static::convert(intdiv($n, 10000000)).' Crore '.static::convert($n % 10000000));
    }
}
