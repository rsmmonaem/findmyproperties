<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Marketplace\Http\Requests\StorePublicRequirementRequest;
use App\Modules\Marketplace\Services\PublicRequirementService;
use App\Modules\SavedAlerts\Services\SavedPropertyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicRequirementController extends Controller
{
    public function __construct(
        private readonly PublicRequirementService $requirementService,
        private readonly SavedPropertyService $savedPropertyService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['intent', 'area', 'category', 'urgency', 'q']);

        $requirements = $this->requirementService->listPublicRequirements($filters, $user);

        return view('listings.requirements', [
            'requirements' => $requirements,
            'areas' => $this->requirementService->getAreas(),
            'categories' => $this->requirementService->getCategories(),
            'filters' => $filters,
            'userSavedCount' => $this->savedPropertyService->getSavedCount($user),
            'breadcrumbJsonLd' => [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Home',
                        'item' => route('home'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => 'Buyer Requirements',
                        'item' => route('requirements.index'),
                    ],
                ],
            ],
        ]);
    }

    public function store(StorePublicRequirementRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $requirement = $this->requirementService->createRequirement($user, $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'requirement_id' => $requirement->id,
                'reference_code' => $requirement->reference_code,
                'message' => 'Your buyer requirement has been published.',
            ], 201);
        }

        return redirect()
            ->route('requirements.index')
            ->with('requirement_success', "Requirement #{$requirement->reference_code} published to verified sellers and brokers.");
    }
}
