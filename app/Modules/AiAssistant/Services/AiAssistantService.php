<?php

namespace App\Modules\AiAssistant\Services;

use App\Models\Lead;
use App\Models\OrganizationMember;
use App\Models\Property;
use App\Models\User;
use App\Modules\AiAssistant\Contracts\AiAssistantServiceInterface;
use App\Modules\AuditSecurity\Services\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

class AiAssistantService implements AiAssistantServiceInterface
{
    public function __construct(
        private readonly RuleBasedAiProvider $fallbackProvider,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function suggestLeadPriorityAndSummary(Lead $lead, ?User $actor = null): array
    {
        $this->authorizeLeadAccess($lead, $actor);

        $provider = $this->resolveProvider();
        $result = $provider->suggestLeadPriorityAndSummary($lead, $actor);
        $result['human_approval_required'] = true;
        $result['auto_applied'] = false;
        $result['mutated_financial_records'] = false;

        $this->auditSuggestion('lead_summary', $lead, $lead->organization_id, $result, $actor);

        return $result;
    }

    /**
     * @throws AuthorizationException
     */
    public function suggestListingQuality(Property $property, ?User $actor = null): array
    {
        $this->authorizePropertyAccess($property, $actor);

        $provider = $this->resolveProvider();
        $result = $provider->suggestListingQuality($property, $actor);
        $result['human_approval_required'] = true;
        $result['auto_applied'] = false;
        $result['mutated_financial_records'] = false;

        $this->auditSuggestion('listing_quality', $property, $property->organization_id, $result, $actor);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $context
     *
     * @throws AuthorizationException
     */
    public function suggest(string $type, array $context, ?User $actor = null): array
    {
        if (in_array($type, ['lead_summary', 'lead_priority'], true) && ($context['lead'] ?? null) instanceof Lead) {
            /** @var Lead $lead */
            $lead = $context['lead'];
            $this->authorizeLeadAccess($lead, $actor);

            $result = $this->resolveProvider()->suggest($type, $context, $actor);
            $result['human_approval_required'] = true;
            $result['auto_applied'] = false;
            $result['mutated_financial_records'] = false;

            $this->auditSuggestion($type, $lead, $lead->organization_id, $result, $actor);

            return $result;
        }

        if ($type === 'listing_quality' && ($context['property'] ?? null) instanceof Property) {
            return $this->suggestListingQuality($context['property'], $actor);
        }

        $result = $this->resolveProvider()->suggest($type, $context, $actor);
        $result['human_approval_required'] = true;
        $result['auto_applied'] = false;
        $result['mutated_financial_records'] = false;

        $this->auditSuggestion($type, null, null, $result, $actor);

        return $result;
    }

    private function resolveProvider(): AiAssistantServiceInterface
    {
        if (app()->bound(AiAssistantServiceInterface::class)) {
            $bound = app(AiAssistantServiceInterface::class);
            if ($bound instanceof AiAssistantServiceInterface && ! ($bound instanceof self)) {
                return $bound;
            }
        }

        return $this->fallbackProvider;
    }

    /**
     * @throws AuthorizationException
     */
    private function authorizeLeadAccess(Lead $lead, ?User $actor): void
    {
        if ($actor === null) {
            throw new AuthorizationException('Authentication required for AI lead insights.');
        }

        if ($actor->is_platform_admin === true) {
            return;
        }

        if ((string) $lead->assigned_agent_id === (string) $actor->id) {
            return;
        }

        $isOrgMember = OrganizationMember::query()
            ->where('organization_id', $lead->organization_id)
            ->where('user_id', $actor->id)
            ->where('status', 'active')
            ->exists();

        if (! $isOrgMember) {
            throw new AuthorizationException('You are not authorized to generate AI insights for this lead.');
        }
    }

    /**
     * @throws AuthorizationException
     */
    private function authorizePropertyAccess(Property $property, ?User $actor): void
    {
        if ($actor === null) {
            throw new AuthorizationException('Authentication required for AI listing suggestions.');
        }

        if ($actor->is_platform_admin === true || (string) $property->created_by_user_id === (string) $actor->id) {
            return;
        }

        $isOrgMember = OrganizationMember::query()
            ->where('organization_id', $property->organization_id)
            ->where('user_id', $actor->id)
            ->where('status', 'active')
            ->exists();

        if (! $isOrgMember) {
            throw new AuthorizationException('You are not authorized to generate AI insights for this property.');
        }
    }

    /**
     * @param  array<string, mixed>  $result
     */
    private function auditSuggestion(
        string $type,
        ?Model $auditable,
        ?string $organizationId,
        array $result,
        ?User $actor,
    ): void {
        $this->auditLogger->log(
            action: 'ai.suggestion.generated',
            auditable: $auditable,
            oldValues: null,
            newValues: [
                'suggestion_type' => $type,
                'provider' => $result['provider'] ?? 'rule_based',
                'score' => $result['score'] ?? $result['quality_score'] ?? null,
                'human_approval_required' => true,
                'auto_applied' => false,
                'mutated_financial_records' => false,
            ],
            organizationId: $organizationId,
            actor: $actor,
        );
    }
}
