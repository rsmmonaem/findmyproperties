<?php

namespace App\Modules\Agents\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BuyerRequirement;
use App\Modules\Matching\Services\MatchingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgentMatchingController extends Controller
{
    public function __construct(
        private readonly MatchingService $matchingService,
    ) {}

    public function index(Request $request): View
    {
        $agent = $request->user();
        $requirementId = $request->query('requirement_id');
        $minScore = max(0, min(100, (int) $request->query('min_score', 45)));

        $requirements = BuyerRequirement::query()
            ->where('status', 'active')
            ->with(['area.district', 'category'])
            ->latest()
            ->get();

        $matches = $this->matchingService->findMatchesForAgent(
            $agent,
            is_string($requirementId) && $requirementId !== '' ? $requirementId : null,
            $minScore,
            40
        );

        return view('agent.matching.index', [
            'requirements' => $requirements,
            'matches' => $matches,
            'selectedRequirementId' => $requirementId,
            'minScore' => $minScore,
        ]);
    }
}
