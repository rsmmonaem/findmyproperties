<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Modules\Marketplace\Http\Requests\StoreAppraisalEnquiryRequest;
use App\Modules\Marketplace\Http\Requests\StorePropertyEnquiryRequest;
use App\Modules\Marketplace\Services\PropertyEnquiryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PropertyEnquiryController extends Controller
{
    public function __construct(
        private readonly PropertyEnquiryService $enquiryService,
    ) {}

    public function store(StorePropertyEnquiryRequest $request, Property $property): JsonResponse|RedirectResponse
    {
        abort_if($property->status !== 'published', 404);

        $lead = $this->enquiryService->createLeadFromEnquiry(
            property: $property,
            data: $request->validated(),
            buyerUser: $request->user(),
            landingPage: $request->fullUrl(),
            referrerUrl: $request->headers->get('referer'),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'lead_id' => $lead->id,
                'message' => 'Your enquiry has been sent directly to the seller CRM.',
            ], 201);
        }

        return back()->with(
            'enquiry_success',
            'ধন্যবাদ! আপনার এনকোয়ারি সরাসরি মালিক/সেলারের সিআরএম-এ পাঠানো হয়েছে। তারা শীঘ্রই যোগাযোগ করবেন।'
        );
    }

    public function storeAppraisal(StoreAppraisalEnquiryRequest $request): JsonResponse|RedirectResponse
    {
        $lead = $this->enquiryService->createAppraisalRequest(
            data: $request->validated(),
            user: $request->user(),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'lead_id' => $lead?->id,
                'message' => 'ধন্যবাদ! আমাদের সিনিয়র কনসালট্যান্ট ৩০ মিনিটের মধ্যে কল করবেন।',
            ], 201);
        }

        return back()->with(
            'appraisal_success',
            'ধন্যবাদ! আমাদের সিনিয়র কনসালট্যান্ট ৩০ মিনিটের মধ্যে কল করবেন।'
        );
    }
}
