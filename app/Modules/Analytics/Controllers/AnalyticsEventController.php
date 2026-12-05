<?php

namespace App\Modules\Analytics\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Requests\StoreAnalyticsEventRequest;
use App\Modules\Analytics\Services\FirstPartyAnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnalyticsEventController extends Controller
{
    public function __construct(
        private readonly FirstPartyAnalyticsService $analytics,
    ) {}

    public function store(StoreAnalyticsEventRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $sessionId = $validated['session_id']
            ?? ($request->hasSession() ? $request->session()->getId() : null);

        $event = $this->analytics->track(
            eventName: $validated['event_name'],
            payload: $validated,
            user: $request->user(),
            sessionId: $sessionId,
        );

        return response()->json([
            'status' => 'recorded',
            'event_id' => $event->id,
            'event_name' => $event->event_name,
            'properties' => $event->properties,
        ], 201);
    }

    public function storeConsent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'consent_type' => ['required', 'string', Rule::in(['analytics', 'marketing_gtm', 'enquiry_contact', 'essential'])],
            'granted' => ['required', 'boolean'],
            'policy_version' => ['nullable', 'string', 'max:20'],
            'details' => ['nullable', 'array'],
        ]);

        $sessionId = $request->hasSession() ? $request->session()->getId() : null;

        $consent = $this->analytics->recordConsent(
            data: $validated,
            user: $request->user(),
            sessionId: $sessionId,
            ipAddress: $request->ip(),
        );

        return response()->json([
            'status' => 'recorded',
            'consent_id' => $consent->id,
            'consent_type' => $consent->consent_type,
            'granted' => $consent->granted,
        ], 201);
    }
}
