<?php

namespace App\Modules\AiAssistant\Contracts;

use App\Models\Lead;
use App\Models\Property;
use App\Models\User;

interface AiAssistantServiceInterface
{
    /**
     * Generate a non-mutating priority and summary recommendation for a lead.
     *
     * @return array<string, mixed>
     */
    public function suggestLeadPriorityAndSummary(Lead $lead, ?User $actor = null): array;

    /**
     * Generate a non-mutating quality & completeness suggestion for a property listing.
     *
     * @return array<string, mixed>
     */
    public function suggestListingQuality(Property $property, ?User $actor = null): array;

    /**
     * Dispatch a general AI suggestion request without altering transactional or financial records.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function suggest(string $type, array $context, ?User $actor = null): array;
}
