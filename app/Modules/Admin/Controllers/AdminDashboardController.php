<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\DashboardWidget;
use App\Models\Organization;
use App\Models\PropertyCategory;
use App\Modules\Admin\Services\AdminDashboardService;
use App\Modules\Admin\Services\ChartDataService;
use App\Modules\Admin\Services\DashboardFilterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly AdminDashboardService $dashboard,
        private readonly DashboardFilterService $filterService,
        private readonly ChartDataService $chartDataService,
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $filters = $this->filterService->resolve($request);
        $kpis = $this->dashboard->getPlatformKpis();
        $feed = $this->dashboard->getOperationalFeed();
        $charts = $this->chartDataService->buildDashboardCharts($filters);
        $widgets = DashboardWidget::where('is_enabled', true)->orderBy('sort_order')->get();
        $organizations = Organization::orderBy('name')->get(['id', 'name']);
        $categories = PropertyCategory::where('is_active', true)->orderBy('name_en')->get(['id', 'name_en']);

        if ($request->expectsJson()) {
            return response()->json([
                'kpis' => $kpis,
                'charts' => $charts,
                'feed' => $feed,
            ]);
        }

        return view('admin.dashboard', [
            'kpis' => $kpis,
            'feed' => $feed,
            'charts' => $charts,
            'filters' => $filters,
            'presets' => DashboardFilterService::PRESETS,
            'widgets' => $widgets,
            'organizations' => $organizations,
            'categories' => $categories,
        ]);
    }

    public function chartData(Request $request): JsonResponse
    {
        $filters = $this->filterService->resolve($request);

        return response()->json([
            'filters' => [
                'preset' => $filters['preset'],
                'start' => $filters['start']->toIso8601String(),
                'end' => $filters['end']->toIso8601String(),
                'timezone' => $filters['timezone'],
            ],
            'charts' => $this->chartDataService->buildDashboardCharts($filters),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->filterService->resolve($request);
        $charts = $this->chartDataService->buildDashboardCharts($filters);

        return Response::streamDownload(function () use ($charts, $filters): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['FindMyProperties Super Admin Intelligence Export', $filters['start']->toDateString().' to '.$filters['end']->toDateString()]);
            fputcsv($out, ['Section', 'Metric / Label', 'Value']);

            foreach ($charts['personas']['labels'] as $idx => $label) {
                fputcsv($out, ['Personas', $label, $charts['personas']['values'][$idx] ?? 0]);
            }
            foreach ($charts['finance']['labels'] as $idx => $label) {
                fputcsv($out, ['Finance (BDT)', $label, $charts['finance']['values'][$idx] ?? 0]);
            }
            fputcsv($out, ['Native Ads', 'Impressions', $charts['native_ads']['impressions']]);
            fputcsv($out, ['Native Ads', 'Clicks', $charts['native_ads']['clicks']]);
            fputcsv($out, ['Native Ads', 'CTR (%)', $charts['native_ads']['ctr']]);
            fclose($out);
        }, 'findmyproperties-intelligence-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
