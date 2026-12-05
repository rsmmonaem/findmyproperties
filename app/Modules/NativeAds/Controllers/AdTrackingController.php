<?php

namespace App\Modules\NativeAds\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AdCreative;
use App\Modules\NativeAds\Requests\TrackAdImpressionRequest;
use App\Modules\NativeAds\Services\NativeAdService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdTrackingController extends Controller
{
    public function __construct(
        private readonly NativeAdService $nativeAds,
    ) {}

    public function impression(TrackAdImpressionRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $creative = AdCreative::query()->findOrFail($validated['creative_id']);

        [$sessionFingerprint, $ipHash] = $this->nativeAds->fingerprint($request);

        $result = $this->nativeAds->recordImpression(
            creative: $creative,
            user: $request->user(),
            sessionFingerprint: $sessionFingerprint,
            ipHash: $ipHash,
            pagePath: $validated['page_path'] ?? null,
        );

        return response()->json($result, 202);
    }

    public function click(Request $request, AdCreative $creative): RedirectResponse|JsonResponse
    {
        [$sessionFingerprint, $ipHash] = $this->nativeAds->fingerprint($request);

        $referrer = $request->headers->get('referer');
        $referrerPath = is_string($referrer) ? (parse_url($referrer, PHP_URL_PATH) ?: null) : null;

        $result = $this->nativeAds->recordClick(
            creative: $creative,
            user: $request->user(),
            sessionFingerprint: $sessionFingerprint,
            ipHash: $ipHash,
            referrerPath: $referrerPath,
        );

        if ($request->expectsJson()) {
            return response()->json($result, 202);
        }

        return redirect()->to($result['destination_url']);
    }
}
