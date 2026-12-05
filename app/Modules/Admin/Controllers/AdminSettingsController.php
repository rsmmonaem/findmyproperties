<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\FeatureFlag;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Modules\Admin\Services\SettingsGovernanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    public function __construct(
        private readonly SettingsGovernanceService $settingsService,
    ) {}

    public function index(): View
    {
        $settings = PlatformSetting::with('versions')
            ->orderBy('group')
            ->orderBy('key')
            ->get()
            ->groupBy('group');

        $flags = FeatureFlag::orderBy('key')->get();

        return view('admin.settings', [
            'settingsByGroup' => $settings,
            'featureFlags' => $flags,
        ]);
    }

    public function updateSetting(Request $request, PlatformSetting $setting): RedirectResponse
    {
        $validated = $request->validate([
            'value' => ['nullable', 'string', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $admin */
        $admin = $request->user();
        $this->settingsService->updateSetting(
            $setting,
            $validated['value'] ?? '',
            $validated['reason'] ?? 'Updated via Super Admin Settings Center',
            $admin,
            $request
        );

        return back()->with('status', "Setting '{$setting->key}' updated (v".($setting->current_version + 1).').');
    }

    public function toggleFlag(Request $request, FeatureFlag $flag): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $updated = $this->settingsService->toggleFeatureFlag($flag, $admin, $request);

        return back()->with('status', "Feature flag '{$updated->name}' is now ".($updated->is_enabled ? 'ENABLED' : 'DISABLED').'.');
    }
}
