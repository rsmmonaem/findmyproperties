<?php

namespace App\Modules\AiAssistant\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Property;
use App\Modules\AiAssistant\Requests\AiSuggestRequest;
use App\Modules\AiAssistant\Services\AiAssistantService;
use Illuminate\Http\JsonResponse;

class AiSuggestController extends Controller
{
    public function __construct(
        private readonly AiAssistantService $aiAssistant,
    ) {}

    public function suggest(AiSuggestRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $type = $validated['type'];
        $actor = $request->user();

        if (in_array($type, ['lead_summary', 'lead_priority'], true)) {
            $lead = Lead::query()->findOrFail($validated['lead_id']);
            $suggestion = $this->aiAssistant->suggest($type, ['lead' => $lead], $actor);

            return response()->json([
                'status' => 'ok',
                'human_approval_required' => true,
                'auto_applied' => false,
                'mutated_financial_records' => false,
                'suggestion' => $suggestion,
            ]);
        }

        $property = Property::query()->findOrFail($validated['property_id']);
        $suggestion = $this->aiAssistant->suggestListingQuality($property, $actor);

        return response()->json([
            'status' => 'ok',
            'human_approval_required' => true,
            'auto_applied' => false,
            'mutated_financial_records' => false,
            'suggestion' => $suggestion,
        ]);
    }
}
