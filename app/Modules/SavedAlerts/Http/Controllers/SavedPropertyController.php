<?php

declare(strict_types=1);

namespace App\Modules\SavedAlerts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Modules\SavedAlerts\Services\SavedPropertyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SavedPropertyController extends Controller
{
    public function __construct(
        private readonly SavedPropertyService $savedPropertyService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $savedRecords = $this->savedPropertyService->listSavedForUser($user);

        return view('listings.saved', [
            'savedRecords' => $savedRecords,
            'savedCount' => $savedRecords->total(),
        ]);
    }

    public function toggle(Request $request, string $property): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $propertyModel = $this->resolvePublishedProperty($property);
        $notes = $request->string('notes')->trim()->limit(500)->toString() ?: null;

        $result = $this->savedPropertyService->toggle($user, $propertyModel, $notes);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'saved' => $result['saved'],
                'saves_count' => $result['saves_count'],
                'user_saved_count' => $result['user_saved_count'],
                'message' => $result['saved']
                    ? 'Property saved to your shortlist.'
                    : 'Property removed from your shortlist.',
            ]);
        }

        return back()->with(
            'status',
            $result['saved']
                ? 'Property saved to your shortlist.'
                : 'Property removed from your shortlist.'
        );
    }

    private function resolvePublishedProperty(string $identifier): Property
    {
        $query = Property::query()->published();

        if (Str::isUuid($identifier)) {
            $query->where('id', $identifier);
        } else {
            $query->where('slug', $identifier);
        }

        return $query->firstOrFail();
    }
}
