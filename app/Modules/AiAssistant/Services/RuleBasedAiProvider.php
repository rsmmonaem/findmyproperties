<?php

namespace App\Modules\AiAssistant\Services;

use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use App\Modules\AiAssistant\Contracts\AiAssistantServiceInterface;

class RuleBasedAiProvider implements AiAssistantServiceInterface
{
    public function suggestLeadPriorityAndSummary(Lead $lead, ?User $actor = null): array
    {
        $lead->loadMissing([
            'property:id,title,asking_price,area_id,intent',
            'property.area:id,name_en',
            'stage:id,name,slug',
            'callTasks:id,lead_id,status,scheduled_at',
            'activities:id,lead_id,type,created_at',
        ]);

        $score = 45;
        $signals = [];

        $askingPrice = (int) ($lead->property?->asking_price ?? 0);
        $budget = (int) ($lead->estimated_budget ?? 0);

        if ($budget > 0 && $askingPrice > 0) {
            $ratio = $budget / $askingPrice;
            if ($ratio >= 0.90) {
                $score += 25;
                $signals[] = 'Estimated budget covers >= 90% of asking price';
            } elseif ($ratio >= 0.70) {
                $score += 12;
                $signals[] = 'Estimated budget within 70-89% negotiation band';
            }
        } elseif ($budget >= 10000000) {
            $score += 15;
            $signals[] = 'High-value budget signal (>= ৳1 Cr)';
        }

        $messageLower = mb_strtolower((string) $lead->message);
        $urgentKeywords = ['urgent', 'visit', 'today', 'tomorrow', 'cash', 'ready', 'loan approved', 'booking', 'জরুরি', 'দেখতে'];
        foreach ($urgentKeywords as $keyword) {
            if (str_contains($messageLower, $keyword)) {
                $score += 15;
                $signals[] = "High-intent keyword detected ({$keyword})";
                break;
            }
        }

        $overdueCalls = $lead->callTasks
            ->whereIn('status', ['scheduled', 'pending'])
            ->filter(fn ($task) => $task->scheduled_at !== null && $task->scheduled_at->isPast())
            ->count();

        if ($overdueCalls > 0) {
            $score += 15;
            $signals[] = "{$overdueCalls} overdue call task(s) need immediate follow-up";
        }

        if ($lead->consent_given) {
            $score += 5;
        }

        $score = min(100, $score);

        $suggestedPriority = match (true) {
            $score >= 85 => 'urgent',
            $score >= 68 => 'high',
            $score >= 45 => 'medium',
            default => 'low',
        };

        $propertyTitle = $lead->property?->title ?? 'General Property Enquiry';
        $areaName = $lead->property?->area?->name_en ?? 'Bangladesh';
        $stageName = $lead->stage?->name ?? 'Open';
        $preferredChannel = $lead->preferred_contact ?? 'phone';

        $summary = sprintf(
            'Lead in [%s] stage for "%s" (%s). Current priority: %s; AI recommended priority: %s (score %d/100). Preferred channel: %s.',
            $stageName,
            $propertyTitle,
            $areaName,
            $lead->priority,
            $suggestedPriority,
            $score,
            $preferredChannel
        );

        $nextAction = $overdueCalls > 0
            ? 'Clear overdue callback immediately via '.$preferredChannel.' and confirm visit slot.'
            : 'Reach out via '.$preferredChannel.' to qualify timeline, payment mode (cash/bank loan), and schedule site visit.';

        $draftReply = sprintf(
            'Assalamu Alaikum, thank you for your enquiry regarding %s (%s) on FindMyProperties.xyz. Are you available for a quick call or site visit this week?',
            $propertyTitle,
            $areaName
        );

        return [
            'provider' => 'rule_based',
            'type' => 'lead_summary',
            'lead_id' => $lead->id,
            'suggested_priority' => $suggestedPriority,
            'score' => $score,
            'signals' => $signals,
            'summary' => $summary,
            'recommended_next_action' => $nextAction,
            'draft_reply_for_human_approval' => $draftReply,
            'human_approval_required' => true,
            'auto_applied' => false,
            'mutated_financial_records' => false,
        ];
    }

    public function suggestListingQuality(Property $property, ?User $actor = null): array
    {
        $property->loadMissing(['media:id,property_id,media_type', 'documents:id,property_id,verification_status', 'area:id,name_en', 'category:id,name_en']);

        $score = 20;
        $strengths = [];
        $suggestions = [];

        if (mb_strlen((string) $property->title) >= 20) {
            $score += 12;
            $strengths[] = 'Descriptive English title present';
        } else {
            $suggestions[] = 'Expand listing title to at least 20 characters including location and key feature (e.g., bedrooms or road/block).';
        }

        if (filled($property->title_bn)) {
            $score += 10;
            $strengths[] = 'Bilingual Bangla title improves local search discovery';
        } else {
            $suggestions[] = 'Add a Bangla title (title_bn) to increase organic CTR from Bangladeshi buyers.';
        }

        if (mb_strlen((string) $property->description) >= 120) {
            $score += 15;
            $strengths[] = 'Comprehensive property description (>= 120 chars)';
        } else {
            $suggestions[] = 'Write at least 120 characters detailing neighborhood landmarks, utilities (Titas gas/generator/lift), and handover status.';
        }

        $photoCount = $property->media->where('media_type', 'photo')->count();
        if ($photoCount >= 5) {
            $score += 18;
            $strengths[] = "{$photoCount} property photos attached";
        } elseif ($photoCount > 0) {
            $score += 9;
            $suggestions[] = "Add at least 5 high-resolution photos (currently {$photoCount}) covering living room, bedrooms, kitchen, and building facade.";
        } else {
            $suggestions[] = 'Upload property photos immediately; listings without photos receive significantly fewer buyer enquiries.';
        }

        if ($property->documents->isNotEmpty()) {
            $score += 10;
            $strengths[] = 'Verification documents uploaded';
        } else {
            $suggestions[] = 'Upload title deed / mutation / utility clearance documents to earn the Verified badge.';
        }

        if ($property->latitude !== null && $property->longitude !== null) {
            $score += 8;
            $strengths[] = 'Geocoded coordinates set for map & radius search';
        } else {
            $suggestions[] = 'Set latitude and longitude so the property appears in map & PostGIS proximity searches.';
        }

        if ($property->is_rajuk_approved) {
            $score += 7;
            $strengths[] = 'RAJUK approval flagged';
        }

        $score = min(100, $score);
        $grade = match (true) {
            $score >= 85 => 'A',
            $score >= 70 => 'B',
            $score >= 50 => 'C',
            default => 'D',
        };

        $areaName = $property->area?->name_en ?? 'Prime Location';
        $categoryName = $property->category?->name_en ?? 'Property';
        $suggestedTitle = trim(sprintf(
            '%s%s in %s (%s %s)',
            $property->bedrooms ? $property->bedrooms.'-Bed ' : '',
            $categoryName,
            $areaName,
            number_format((float) $property->size_value),
            $property->size_unit
        ));

        return [
            'provider' => 'rule_based',
            'type' => 'listing_quality',
            'property_id' => $property->id,
            'quality_score' => $score,
            'grade' => $grade,
            'strengths' => $strengths,
            'suggestions' => $suggestions,
            'suggested_title_improvements' => $suggestedTitle,
            'human_approval_required' => true,
            'auto_applied' => false,
            'mutated_financial_records' => false,
        ];
    }

    public function suggest(string $type, array $context, ?User $actor = null): array
    {
        if (in_array($type, ['lead_summary', 'lead_priority'], true) && ($context['lead'] ?? null) instanceof Lead) {
            $result = $this->suggestLeadPriorityAndSummary($context['lead'], $actor);
            $result['type'] = $type;

            return $result;
        }

        if ($type === 'listing_quality' && ($context['property'] ?? null) instanceof Property) {
            return $this->suggestListingQuality($context['property'], $actor);
        }

        return [
            'provider' => 'rule_based',
            'type' => $type,
            'summary' => 'Rule-based fallback suggestion generated. Human review required before applying.',
            'suggestions' => [
                'Verify buyer budget and preferred contact window before scheduling a site visit.',
                'Ensure listing title, location coordinates, and verification documents are complete.',
            ],
            'human_approval_required' => true,
            'auto_applied' => false,
            'mutated_financial_records' => false,
        ];
    }
}
