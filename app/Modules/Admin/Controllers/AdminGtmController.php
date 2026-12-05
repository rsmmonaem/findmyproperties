<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\GtmConfiguration;
use App\Models\User;
use App\Modules\Admin\Services\SettingsGovernanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminGtmController extends Controller
{
    public function __construct(
        private readonly SettingsGovernanceService $settingsService,
    ) {}

    public function index(): View
    {
        $configs = GtmConfiguration::with('versions')->orderBy('environment')->get();

        return view('admin.gtm', [
            'configs' => $configs,
        ]);
    }

    public function update(Request $request, GtmConfiguration $config): RedirectResponse
    {
        $validated = $request->validate([
            'is_enabled' => ['nullable', 'boolean'],
            'container_id' => ['nullable', 'string', 'max:32'],
            'domain_mapping' => ['nullable', 'string', 'max:255'],
            'consent_required' => ['nullable', 'boolean'],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $updated = $this->settingsService->updateGtmConfig($config, [
            'is_enabled' => $request->boolean('is_enabled'),
            'container_id' => $validated['container_id'] ?? null,
            'domain_mapping' => $validated['domain_mapping'] ?? null,
            'consent_required' => $request->boolean('consent_required'),
        ], $admin, $request);

        return back()->with('status', "GTM configuration for '{$updated->environment}' saved (v{$updated->version}).");
    }
}
