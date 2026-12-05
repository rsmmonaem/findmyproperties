<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Modules\Marketplace\Http\Requests\StorePropertyReportRequest;
use App\Modules\Marketplace\Services\PropertyReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class PropertyReportController extends Controller
{
    public function __construct(
        private readonly PropertyReportService $reportService,
    ) {}

    public function store(StorePropertyReportRequest $request, string $property): JsonResponse|RedirectResponse
    {
        $propertyModel = $this->resolveProperty($property);
        $validated = $request->validated();

        $complaint = $this->reportService->reportProperty(
            property: $propertyModel,
            reason: $validated['reason'],
            description: $validated['description'] ?? null,
            reporter: $request->user(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'report_id' => $complaint->id,
                'message' => 'Thank you. Our compliance desk has received your report.',
            ], 201);
        }

        return back()->with(
            'report_success',
            'রিপোর্ট জমা হয়েছে। আমাদের মডারেশন টিম দ্রুত লিস্টিংটি যাচাই করবে।'
        );
    }

    private function resolveProperty(string $identifier): Property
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
