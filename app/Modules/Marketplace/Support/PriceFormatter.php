<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Support;

use App\Models\Property;

class PriceFormatter
{
    private const BENGALI_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    private const ENGLISH_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    /**
     * Format a BDT monetary amount in English compact notation (e.g. ৳2.45 Cr, ৳42,000).
     */
    public static function formatBdt(int|float|null $amount, bool $isMonthly = false): string
    {
        if ($amount === null) {
            return 'Price on Request';
        }

        $value = (float) $amount;
        $suffix = $isMonthly ? '/month' : '';

        if ($value >= 10_000_000) {
            $crores = number_format($value / 10_000_000, 2);

            return "৳{$crores} Cr{$suffix}";
        }

        if ($value >= 100_000) {
            $lacs = rtrim(rtrim(number_format($value / 100_000, 2), '0'), '.');

            return "৳{$lacs} Lac{$suffix}";
        }

        return '৳'.number_format((int) round($value)).$suffix;
    }

    /**
     * Format a BDT monetary amount in Bengali compact notation (e.g. ৳২.৪৫ কোটি, ৳৪২,০০০/মাস).
     */
    public static function formatBdtBn(int|float|null $amount, bool $isMonthly = false): string
    {
        if ($amount === null) {
            return 'আলোচনা সাপেক্ষে';
        }

        $value = (float) $amount;
        $suffix = $isMonthly ? '/মাস' : '';

        if ($value >= 10_000_000) {
            $crores = self::toBengaliDigits(number_format($value / 10_000_000, 2));

            return "৳{$crores} কোটি{$suffix}";
        }

        if ($value >= 100_000) {
            $lacs = self::toBengaliDigits(rtrim(rtrim(number_format($value / 100_000, 2), '0'), '.'));

            return "৳{$lacs} লাখ{$suffix}";
        }

        return '৳'.self::toBengaliDigits(number_format((int) round($value))).$suffix;
    }

    public static function toBengaliDigits(int|float|string $value): string
    {
        return str_replace(self::ENGLISH_DIGITS, self::BENGALI_DIGITS, (string) $value);
    }

    public static function toEnglishDigits(string $value): string
    {
        return str_replace(self::BENGALI_DIGITS, self::ENGLISH_DIGITS, $value);
    }

    /**
     * Parse human-entered price strings like "৳ 50 Lac", "৳ 5.00 Cr", "42,000", or "5000000".
     */
    public static function parseHumanBdt(mixed $input): ?int
    {
        if ($input === null || $input === '') {
            return null;
        }

        if (is_int($input) || is_float($input)) {
            $num = (int) round((float) $input);

            return $num >= 0 ? $num : null;
        }

        $raw = strtolower(trim(self::toEnglishDigits((string) $input)));
        $raw = str_replace(['৳', 'bdt', 'tk', ',', '/mo', '/month'], '', $raw);
        $raw = trim($raw);

        if ($raw === '' || ! preg_match('/([0-9]+(?:\.[0-9]+)?)/', $raw, $matches)) {
            return null;
        }

        $number = (float) $matches[1];

        if (str_contains($raw, 'cr') || str_contains($raw, 'crore') || str_contains($raw, 'কোটি')) {
            return (int) round($number * 10_000_000);
        }

        if (str_contains($raw, 'lac') || str_contains($raw, 'lakh') || str_contains($raw, 'লাখ')) {
            return (int) round($number * 100_000);
        }

        if (preg_match('/[0-9]\s*k\b/', $raw)) {
            return (int) round($number * 1_000);
        }

        return (int) round($number);
    }

    /**
     * Resolve budget range presets from the Home Page Search Console.
     *
     * @return array{0: ?int, 1: ?int}
     */
    public static function parseBudgetPreset(?string $preset): array
    {
        return match ($preset) {
            '30l-70l' => [3_000_000, 7_000_000],
            '70l-1.5c' => [7_000_000, 15_000_000],
            '1.5c-3.5c' => [15_000_000, 35_000_000],
            '3.5c-7c' => [35_000_000, 70_000_000],
            '7c-15c' => [70_000_000, null],
            '15k-30k' => [15_000, 30_000],
            '30k-60k' => [30_000, 60_000],
            '60k-1.2l' => [60_000, 120_000],
            '1.2l-3.5l' => [120_000, 350_000],
            'comm-1' => [80_000, 250_000],
            'comm-2' => [50_000_000, 150_000_000],
            'comm-3' => [150_000_000, null],
            'land-1' => [4_000_000, 12_000_000],
            'land-2' => [12_000_000, 30_000_000],
            'land-3' => [30_000_000, null],
            default => [null, null],
        };
    }

    /**
     * Resolve primary image URL for a Property, avoiding broken links.
     */
    public static function primaryImageUrl(Property $property, bool $preferThumbnail = true): string
    {
        $media = ($property->relationLoaded('media')
            ? $property->media
            : $property->media()->get())
            ->whereIn('media_type', ['image', 'photo']);

        $primary = $media->firstWhere('is_primary', true)
            ?? $media->first();

        $chosen = $preferThumbnail ? ($primary?->thumbnail_path ?: $primary?->path) : $primary?->path;

        if (is_string($chosen) && $chosen !== '') {
            if (str_starts_with($chosen, 'http://') || str_starts_with($chosen, 'https://') || str_starts_with($chosen, '/')) {
                return $chosen;
            }

            return asset('storage/'.ltrim($chosen, '/'));
        }

        return asset('images/property-fallback.svg');
    }

    public static function isMonthlyIntent(?string $intent): bool
    {
        return in_array($intent, ['rent', 'lease', 'roommate', 'roommates'], true);
    }
}
