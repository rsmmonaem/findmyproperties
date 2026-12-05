<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\UserStatusHistory;
use App\Modules\Admin\Services\SettingsGovernanceService;
use App\Modules\Admin\Services\UserControlService;
use App\Modules\AuditSecurity\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function __construct(
        private readonly UserControlService $userControl,
        private readonly AuditLogger $auditLogger,
        private readonly SettingsGovernanceService $settingsService,
    ) {}

    public function index(Request $request): View
    {
        $persona = $request->string('persona')->toString();
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $query = User::query()
            ->with([
                'personas:id,user_id,persona,status,completion_pct',
                'verifications:id,user_id,persona,status,document_type',
                'ownedOrganizations:id,owner_user_id,name,type,verification_status',
            ])
            ->withCount(['properties', 'buyerRequirements'])
            ->orderByDesc('created_at');

        if (in_array($persona, ['buyer', 'seller', 'agent'], true)) {
            $query->where(function ($q) use ($persona): void {
                $q->where('signup_persona', $persona)
                    ->orWhere('active_persona', $persona)
                    ->orWhereHas('personas', fn ($pq) => $pq->where('persona', $persona)->where('status', 'active'));
            });
        }

        if (in_array($status, ['active', 'suspended', 'blocked', 'deactivated'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($needle): void {
                $q->whereRaw('LOWER(name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(COALESCE(phone, \'\')) LIKE ?', [$needle]);
            });
        }

        $recentStatusHistory = UserStatusHistory::with(['user:id,name,email', 'actor:id,name'])
            ->latest('created_at')
            ->limit(10)
            ->get();

        $termsSetting = PlatformSetting::firstOrCreate(
            ['key' => 'terms_of_use'],
            [
                'group' => 'general',
                'value' => 'By using FindMyProperties.xyz, all buyers, sellers, and agents agree to provide accurate property information, follow Bangladesh real estate compliance, and respect tenant privacy.',
                'value_type' => 'string',
                'is_public' => true,
            ]
        );

        return view('admin.users', [
            'users' => $query->paginate(15)->withQueryString(),
            'recentStatusHistory' => $recentStatusHistory,
            'termsSetting' => $termsSetting,
            'filters' => [
                'persona' => $persona,
                'status' => $status,
                'q' => $search,
            ],
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
            'active_persona' => ['required', 'string', Rule::in(['buyer', 'seller', 'agent'])],
            'preferred_locale' => ['nullable', 'string', Rule::in(['en', 'bn'])],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $oldValues = $user->only(['name', 'email', 'phone', 'active_persona', 'preferred_locale']);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? $user->email,
            'phone' => $validated['phone'] ?? $user->phone,
            'active_persona' => $validated['active_persona'],
            'preferred_locale' => $validated['preferred_locale'] ?? $user->preferred_locale,
        ]);

        UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            ['display_name' => $validated['name']]
        );

        $this->auditLogger->log(
            action: 'user.profile.updated_by_admin',
            auditable: $user,
            oldValues: $oldValues,
            newValues: $user->only(['name', 'email', 'phone', 'active_persona', 'preferred_locale']),
            actor: $actor,
            request: $request,
        );

        return back()->with('status', "User {$user->name} updated successfully.");
    }

    public function updateTerms(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'terms_of_use' => ['required', 'string', 'min:10', 'max:10000'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $setting = PlatformSetting::firstOrCreate(
            ['key' => 'terms_of_use'],
            ['group' => 'general', 'value' => '', 'value_type' => 'string', 'is_public' => true]
        );

        $this->settingsService->updateSetting(
            $setting,
            $validated['terms_of_use'],
            $validated['reason'] ?? 'Updated Terms of Use from Users & Governance',
            $actor,
            $request
        );

        return back()->with('status', 'Platform Terms of Use updated and versioned.');
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['active', 'suspended', 'blocked', 'deactivated'])],
            'reason' => ['required_if:status,suspended,blocked,deactivated', 'nullable', 'string', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $reason = trim((string) ($validated['reason'] ?? '')) ?: 'Administrative status update';

        $this->userControl->updateStatus($user, $validated['status'], $reason, $actor, $request);

        return back()->with('status', "User {$user->name} status updated to {$validated['status']}.");
    }
}
