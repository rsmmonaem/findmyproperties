<?php

namespace App\Modules\Admin\Services;

use App\Models\AdCampaign;
use App\Models\AdClick;
use App\Models\AdImpression;
use App\Models\AnalyticsEvent;
use App\Models\BusinessTransaction;
use App\Models\CallTask;
use App\Models\CommissionLedger;
use App\Models\Deal;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class ChartDataService
{
    /**
     * Build all real database-backed charts & system health metrics for Super Admin Control Tower.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildDashboardCharts(array $filters): array
    {
        $start = $filters['start']->utc();
        $end = $filters['end']->utc();

        // 1. Registrations Trend
        $regRows = User::query()
            ->whereBetween('created_at', [$start, $end])
            ->when($filters['persona'], fn ($q, $p) => $q->where('signup_persona', $p))
            ->select(DB::raw("DATE(created_at AT TIME ZONE 'Asia/Dhaka') as day"), DB::raw('COUNT(*) as total'))
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day')
            ->all();

        // 2. Persona Distribution
        $personaDist = User::query()
            ->select('signup_persona', DB::raw('COUNT(*) as total'))
            ->groupBy('signup_persona')
            ->pluck('total', 'signup_persona')
            ->all();

        // 3. Property Status & Intent
        $propStatus = Property::query()
            ->when($filters['organization_id'], fn ($q, $o) => $q->where('organization_id', $o))
            ->when($filters['category_id'], fn ($q, $c) => $q->where('category_id', $c))
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $propIntent = Property::query()
            ->when($filters['organization_id'], fn ($q, $o) => $q->where('organization_id', $o))
            ->select('intent', DB::raw('COUNT(*) as total'))
            ->groupBy('intent')
            ->pluck('total', 'intent')
            ->all();

        // 4. CRM Lead Pipeline Funnel
        $leadFunnel = Lead::query()
            ->when($filters['organization_id'], fn ($q, $o) => $q->where('organization_id', $o))
            ->whereBetween('created_at', [$start, $end])
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        // 5. Call Management Metrics
        $callStats = CallTask::query()
            ->when($filters['organization_id'], fn ($q, $o) => $q->where('organization_id', $o))
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        // 6. Financial Analytics (Platform Revenue vs Commission Payables — NEVER counting property asking prices)
        $grossPlatformRevenue = (float) BusinessTransaction::query()
            ->where('status', 'succeeded')
            ->where('direction', 'credit')
            ->whereBetween('transacted_at', [$start, $end])
            ->sum('amount');

        $reversedAmount = (float) BusinessTransaction::query()
            ->whereIn('status', ['reversed', 'refunded'])
            ->whereBetween('transacted_at', [$start, $end])
            ->sum('amount');

        $commissionPending = (float) CommissionLedger::query()->where('entry_type', 'accrual')->where('status', 'pending')->sum('amount');
        $commissionApproved = (float) CommissionLedger::query()->where('entry_type', 'accrual')->where('status', 'approved')->sum('amount');
        $commissionPaid = (float) CommissionLedger::query()->where('entry_type', 'payout')->where('status', 'paid')->sum('amount');

        // 7. Native Advertising Analytics
        $impressions = AdImpression::query()->whereBetween('created_at', [$start, $end])->count();
        $clicks = AdClick::query()->whereBetween('created_at', [$start, $end])->count();
        $ctr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0.0;
        $adCampaignStatuses = AdCampaign::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        // 8. Traffic & Analytics Events
        $trafficEvents = AnalyticsEvent::query()
            ->whereBetween('created_at', [$start, $end])
            ->select('event_name', DB::raw('COUNT(*) as total'))
            ->groupBy('event_name')
            ->orderByDesc('total')
            ->limit(8)
            ->pluck('total', 'event_name')
            ->all();

        // 9. Operational Progress & System Health
        $totalSellers = User::query()->where('signup_persona', 'seller')->count();
        $verifiedOrgs = DB::table('organizations')->where('verification_status', 'verified')->count();
        $totalOrgs = max(1, DB::table('organizations')->count());
        $totalDeals = Deal::query()->count();
        $completedDeals = Deal::query()->where('status', 'completed')->count();

        return [
            'registrations' => [
                'labels' => array_keys($regRows),
                'values' => array_values($regRows),
            ],
            'personas' => [
                'labels' => ['Buyer', 'Seller', 'Agent'],
                'values' => [
                    (int) ($personaDist['buyer'] ?? 0),
                    (int) ($personaDist['seller'] ?? 0),
                    (int) ($personaDist['agent'] ?? 0),
                ],
            ],
            'properties' => [
                'labels' => array_map('ucfirst', array_keys($propStatus)),
                'values' => array_values($propStatus),
                'intent' => $propIntent,
            ],
            'crm_funnel' => [
                'labels' => array_map(fn ($s) => ucwords(str_replace('_', ' ', $s)), array_keys($leadFunnel)),
                'values' => array_values($leadFunnel),
                'calls' => $callStats,
            ],
            'finance' => [
                'gross_revenue' => $grossPlatformRevenue,
                'reversed_amount' => $reversedAmount,
                'commission_pending' => $commissionPending,
                'commission_approved' => $commissionApproved,
                'commission_paid' => $commissionPaid,
                'labels' => ['Gross Revenue', 'Reversed/Refunded', 'Comm. Pending', 'Comm. Approved', 'Comm. Paid'],
                'values' => [$grossPlatformRevenue, $reversedAmount, $commissionPending, $commissionApproved, $commissionPaid],
            ],
            'native_ads' => [
                'impressions' => $impressions,
                'clicks' => $clicks,
                'ctr' => $ctr,
                'campaigns' => $adCampaignStatuses,
            ],
            'traffic' => [
                'labels' => array_keys($trafficEvents),
                'values' => array_values($trafficEvents),
            ],
            'progress' => [
                'org_verification_pct' => (int) round(($verifiedOrgs / $totalOrgs) * 100),
                'verified_orgs' => $verifiedOrgs,
                'total_orgs' => DB::table('organizations')->count(),
                'deal_completion_pct' => $totalDeals > 0 ? (int) round(($completedDeals / $totalDeals) * 100) : 0,
                'completed_deals' => $completedDeals,
                'total_deals' => $totalDeals,
                'total_sellers' => $totalSellers,
            ],
            'system_health' => $this->getSystemHealth(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getSystemHealth(): array
    {
        $dbHealthy = true;
        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            $dbHealthy = false;
        }

        $redisHealthy = true;
        try {
            Redis::ping();
        } catch (\Throwable) {
            $redisHealthy = false;
        }

        return [
            'database' => $dbHealthy ? 'Healthy (PostgreSQL 15.8)' : 'Degraded',
            'redis' => $redisHealthy ? 'Connected (PONG)' : 'Disconnected',
            'pending_jobs' => DB::table('jobs')->count(),
            'failed_jobs' => DB::table('failed_jobs')->count(),
            'active_sessions' => DB::table('sessions')->count(),
        ];
    }
}
