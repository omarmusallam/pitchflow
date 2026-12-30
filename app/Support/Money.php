<?php

namespace App\Support;

class Money
{
    /** Amounts are stored with two decimals in every currency. */
    public const CURRENCIES = [
        'USD' => 'US Dollar',
        'EUR' => 'Euro',
        'GBP' => 'British Pound',
        'SAR' => 'Saudi Riyal',
        'AED' => 'UAE Dirham',
        'QAR' => 'Qatari Riyal',
        'KWD' => 'Kuwaiti Dinar',
        'BHD' => 'Bahraini Dinar',
        'OMR' => 'Omani Rial',
        'JOD' => 'Jordanian Dinar',
        'EGP' => 'Egyptian Pound',
        'ILS' => 'Israeli Shekel',
        'TRY' => 'Turkish Lira',
        'CAD' => 'Canadian Dollar',
        'AUD' => 'Australian Dollar',
    ];

    private const SYMBOLS = ['USD' => '$', 'EUR' => '€', 'GBP' => '£'];

    public static function format(float|string|null $amount, string $currency): string
    {
        return (self::SYMBOLS[$currency] ?? $currency.' ').number_format((float) $amount, 2);
    }

    /**
     * Totals in different currencies cannot be added up, so they are listed.
     *
     * @param  iterable<string, float|string>  $totals  amounts by currency
     */
    public static function formatTotals(iterable $totals, string $defaultCurrency): string
    {
        $totals = collect($totals)->filter(fn ($amount) => (float) $amount !== 0.0);

        if ($totals->isEmpty()) {
            return self::format(0, $defaultCurrency);
        }

        return $totals
            ->sortByDesc(fn ($amount, string $currency) => $currency === $defaultCurrency)
            ->map(fn ($amount, string $currency) => self::format($amount, $currency))
            ->implode(' + ');
    }
}
