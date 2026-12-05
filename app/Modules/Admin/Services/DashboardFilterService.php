<?php

namespace App\Modules\Admin\Services;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DashboardFilterService
{
    public const PRESETS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        '7d' => 'Last 7 Days',
        '30d' => 'Last 30 Days',
        '90d' => 'Last 90 Days',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'this_year' => 'This Year',
        'custom' => 'Custom Range',
    ];

    /**
     * @return array{preset: string, start: CarbonImmutable, end: CarbonImmutable, prev_start: CarbonImmutable, prev_end: CarbonImmutable, timezone: string, persona: ?string, organization_id: ?string, category_id: ?string}
     */
    public function resolve(Request $request): array
    {
        $tz = config('app.timezone', 'Asia/Dhaka');
        $now = CarbonImmutable::now($tz);
        $preset = (string) $request->query('range', '30d');
        if (! array_key_exists($preset, self::PRESETS)) {
            $preset = '30d';
        }

        [$start, $end] = match ($preset) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            'yesterday' => [$now->subDay()->startOfDay(), $now->subDay()->endOfDay()],
            '7d' => [$now->subDays(6)->startOfDay(), $now->endOfDay()],
            '90d' => [$now->subDays(89)->startOfDay(), $now->endOfDay()],
            'this_month' => [$now->startOfMonth(), $now->endOfDay()],
            'last_month' => [$now->subMonth()->startOfMonth(), $now->subMonth()->endOfMonth()],
            'this_year' => [$now->startOfYear(), $now->endOfDay()],
            'custom' => [
                $this->parseDate($request->query('start_date'), $now->subDays(29)->startOfDay(), $tz)->startOfDay(),
                $this->parseDate($request->query('end_date'), $now->endOfDay(), $tz)->endOfDay(),
            ],
            default => [$now->subDays(29)->startOfDay(), $now->endOfDay()],
        };

        $diffDays = max(1, (int) $start->diffInDays($end) + 1);
        $prevEnd = $start->subSecond();
        $prevStart = $prevEnd->subDays($diffDays - 1)->startOfDay();

        return [
            'preset' => $preset,
            'start' => $start,
            'end' => $end,
            'prev_start' => $prevStart,
            'prev_end' => $prevEnd,
            'timezone' => $tz,
            'persona' => $request->filled('persona') ? (string) $request->query('persona') : null,
            'organization_id' => $request->filled('organization_id') ? (string) $request->query('organization_id') : null,
            'category_id' => $request->filled('category_id') ? (string) $request->query('category_id') : null,
        ];
    }

    private function parseDate(mixed $input, CarbonImmutable $fallback, string $tz): CarbonImmutable
    {
        if (! is_string($input) || $input === '') {
            return $fallback;
        }

        try {
            return CarbonImmutable::parse($input, $tz);
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
