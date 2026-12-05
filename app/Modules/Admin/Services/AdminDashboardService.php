<?php

namespace App\Modules\Admin\Services;

use App\Models\AdCampaign;
use App\Models\AdCreative;
use App\Models\AnalyticsEvent;
use App\Models\AuditLog;
use App\Models\CommissionLedger;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\Property;
use App\Models\ReportComplaint;
use App\Models\SecurityEvent;
use App\Models\Subscription;
use App\Models\User;
use App\Models\UserVerification;
use Illuminate\Support\Facades\DB;

class AdminDashboardService
{
    /**
     * Gather real aggregated KPIs across the entire platform.
     *
     * @return array<string, mixed>
     */
    public function getPlatformKpis(): array
    {
        $usersByPersona = User::query()
            ->select('signup_persona', DB::raw('COUNT(*) as total'))
            ->groupBy('signup_persona')
            ->pluck('total', 'signup_persona')
            ->all();

        $propertyCounts = Property::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $leadCounts = Lead::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $pendingCommissionsQuery = CommissionLedger::query()->where('status', 'pending');
        $approvedCommissionsQuery = CommissionLedger::query()->where('status', 'approved');
        $paidCommissionsQuery = CommissionLedger::query()->where('status', 'paid');

        return [
            'total_users' => User::query()->count(),
            'active_users' => User::query()->where('status', 'active')->count(),
            'suspended_users' => User::query()->where('status', 'suspended')->count(),
            'users_by_persona' => [
                'buyer' => (int) ($usersByPersona['buyer'] ?? 0),
                'seller' => (int) ($usersByPersona['seller'] ?? 0),
                'agent' => (int) ($usersByPersona['agent'] ?? 0),
            ],
            'total_organizations' => Organization::query()->count(),
            'verified_organizations' => Organization::query()->where('verification_status', 'verified')->count(),
            'pending_organizations' => Organization::query()->where('verification_status', 'pending')->count(),
            'total_properties' => array_sum($propertyCounts),
            'published_properties' => (int) ($propertyCounts['published'] ?? 0),
            'pending_properties' => (int) ($propertyCounts['pending_review'] ?? 0),
            'paused_properties' => (int) ($propertyCounts['paused'] ?? 0),
            'rejected_properties' => (int) ($propertyCounts['rejected'] ?? 0),
            'total_leads' => array_sum($leadCounts),
            'open_leads' => (int) ($leadCounts['open'] ?? 0),
            'converted_leads' => (int) ($leadCounts['converted'] ?? 0),
            'active_native_ads' => AdCampaign::query()->active()->count(),
            'pending_native_ads' => AdCampaign::query()->where('approval_status', 'pending')->count(),
            'total_ad_impressions' => (int) AdCreative::query()->sum('impressions_count'),
            'total_ad_clicks' => (int) AdCreative::query()->sum('clicks_count'),
            'pending_commissions_count' => (clone $pendingCommissionsQuery)->count(),
            'pending_commissions_amount' => (float) (clone $pendingCommissionsQuery)->sum('amount'),
            'approved_commissions_amount' => (float) $approvedCommissionsQuery->sum('amount'),
            'paid_commissions_amount' => (float) $paidCommissionsQuery->sum('amount'),
            'open_reports' => ReportComplaint::query()->whereIn('status', ['open', 'investigating'])->count(),
            'pending_verifications' => UserVerification::query()->where('status', 'pending')->count(),
            'active_subscriptions' => Subscription::query()->whereIn('status', ['active', 'trialing'])->count(),
            'analytics_events_count' => AnalyticsEvent::query()->count(),
        ];
    }

    /**
     * Retrieve eager-loaded operational queues and recent logs for the dashboard.
     *
     * @return array<string, mixed>
     */
    public function getOperationalFeed(): array
    {
        return [
            'pending_listings' => Property::query()
                ->with(['organization:id,name', 'category:id,name_en', 'area:id,name_en'])
                ->whereIn('status', ['pending_review', 'draft'])
                ->orderByDesc('created_at')
                ->limit(6)
                ->get(),
            'pending_verifications' => UserVerification::query()
                ->with('user:id,name,email,active_persona')
                ->where('status', 'pending')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
            'open_reports' => ReportComplaint::query()
                ->with(['reporter:id,name', 'reportable'])
                ->whereIn('status', ['open', 'investigating'])
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
            'recent_audit_logs' => AuditLog::query()
                ->with('actor:id,name,platform_role')
                ->orderByDesc('created_at')
                ->limit(8)
                ->get(),
            'recent_security_events' => SecurityEvent::query()
                ->with('user:id,name,email')
                ->orderByDesc('created_at')
                ->limit(6)
                ->get(),
            'top_analytics_events' => AnalyticsEvent::query()
                ->select('event_name', DB::raw('COUNT(*) as total'))
                ->groupBy('event_name')
                ->orderByDesc('total')
                ->limit(6)
                ->get(),
        ];
    }

    /**
     * Lightweight badge counters for the admin sidebar navigation.
     *
     * @return array<string, int>
     */
    public function sidebarBadges(): array
    {
        return [
            'pending_listings' => Property::query()->where('status', 'pending_review')->count(),
            'pending_verifications' => UserVerification::query()->where('status', 'pending')->count(),
            'pending_ads' => AdCampaign::query()->where('approval_status', 'pending')->count(),
            'pending_commissions' => CommissionLedger::query()->where('status', 'pending')->count(),
            'open_reports' => ReportComplaint::query()->whereIn('status', ['open', 'investigating'])->count(),
        ];
    }
}
