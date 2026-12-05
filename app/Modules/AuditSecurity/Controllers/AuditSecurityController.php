<?php

namespace App\Modules\AuditSecurity\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsEvent;
use App\Models\AuditLog;
use App\Models\SecurityEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuditSecurityController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->string('tab')->toString();
        if (! in_array($tab, ['audit', 'security', 'analytics'], true)) {
            $tab = 'audit';
        }

        $actionFilter = trim($request->string('action')->toString());
        $severityFilter = $request->string('severity')->toString();
        $eventNameFilter = trim($request->string('event_name')->toString());
        $search = trim($request->string('q')->toString());

        $auditQuery = AuditLog::query()
            ->with(['actor:id,name,email,platform_role', 'organization:id,name'])
            ->orderByDesc('created_at');

        if ($actionFilter !== '') {
            $auditQuery->whereRaw('LOWER(action) LIKE ?', ['%'.mb_strtolower($actionFilter).'%']);
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $auditQuery->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(action) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(auditable_type, \'\')) LIKE ?', [$needle])
                    ->orWhereHas('actor', function ($actorQ) use ($needle): void {
                        $actorQ->whereRaw('LOWER(name) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$needle]);
                    });
            });
        }

        $auditLogs = $auditQuery->paginate(20, ['*'], 'audit_page')->withQueryString();

        $securityQuery = SecurityEvent::query()
            ->with('user:id,name,email,active_persona')
            ->orderByDesc('created_at');

        if (in_array($severityFilter, ['info', 'warning', 'high', 'critical'], true)) {
            $securityQuery->where('severity', $severityFilter);
        }

        $securityEvents = $securityQuery->paginate(20, ['*'], 'security_page')->withQueryString();

        $analyticsQuery = AnalyticsEvent::query()
            ->with('user:id,name,active_persona')
            ->orderByDesc('created_at');

        if ($eventNameFilter !== '') {
            $analyticsQuery->where('event_name', $eventNameFilter);
        }

        $analyticsEvents = $analyticsQuery->paginate(20, ['*'], 'analytics_page')->withQueryString();

        $eventBreakdown = AnalyticsEvent::query()
            ->select('event_name', DB::raw('COUNT(*) as total'))
            ->groupBy('event_name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $severityCounts = SecurityEvent::query()
            ->select('severity', DB::raw('COUNT(*) as total'))
            ->groupBy('severity')
            ->pluck('total', 'severity')
            ->all();

        return view('admin.audit-logs', [
            'tab' => $tab,
            'auditLogs' => $auditLogs,
            'securityEvents' => $securityEvents,
            'analyticsEvents' => $analyticsEvents,
            'eventBreakdown' => $eventBreakdown,
            'severityCounts' => $severityCounts,
            'filters' => [
                'action' => $actionFilter,
                'severity' => $severityFilter,
                'event_name' => $eventNameFilter,
                'q' => $search,
            ],
        ]);
    }
}
