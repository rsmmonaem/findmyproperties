<?php

declare(strict_types=1);

namespace App\Modules\SavedAlerts\Services;

use App\Models\AnalyticsEvent;
use App\Models\Property;
use App\Models\SavedProperty;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SavedPropertyService
{
    /**
     * Toggle saved state for an authenticated user and return updated counters.
     *
     * @return array{saved: bool, saves_count: int, user_saved_count: int}
     */
    public function toggle(User $user, Property $property, ?string $notes = null): array
    {
        $result = DB::transaction(function () use ($user, $property, $notes): array {
            $existing = SavedProperty::query()
                ->where('user_id', $user->id)
                ->where('property_id', $property->id)
                ->first();

            if ($existing) {
                $existing->delete();
                if ($property->saves_count > 0) {
                    $property->decrement('saves_count');
                }
                $saved = false;
            } else {
                SavedProperty::create([
                    'user_id' => $user->id,
                    'property_id' => $property->id,
                    'notes' => $notes,
                    'created_at' => now(),
                ]);
                $property->increment('saves_count');
                $saved = true;
            }

            $property->refresh();

            $userSavedCount = SavedProperty::query()
                ->where('user_id', $user->id)
                ->count();

            return [
                'saved' => $saved,
                'saves_count' => (int) $property->saves_count,
                'user_saved_count' => $userSavedCount,
            ];
        });

        AnalyticsEvent::create([
            'user_id' => $user->id,
            'session_id' => session()->getId() ?: null,
            'event_name' => 'property_saved',
            'active_persona' => $user->active_persona,
            'route_name' => 'listings.save',
            'properties' => [
                'property_id' => $property->id,
                'action' => $result['saved'] ? 'save' : 'unsave',
            ],
            'created_at' => now(),
        ]);

        return $result;
    }

    /**
     * @return list<string>
     */
    public function getSavedPropertyIds(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return SavedProperty::query()
            ->where('user_id', $user->id)
            ->pluck('property_id')
            ->all();
    }

    public function getSavedCount(?User $user): int
    {
        if (! $user) {
            return 0;
        }

        return SavedProperty::query()
            ->where('user_id', $user->id)
            ->count();
    }

    public function listSavedForUser(User $user, int $perPage = 12): LengthAwarePaginator
    {
        return SavedProperty::query()
            ->where('user_id', $user->id)
            ->with([
                'property' => fn ($q) => $q->with([
                    'category',
                    'area.district.division',
                    'locality',
                    'organization',
                    'media',
                    'attributes',
                ]),
            ])
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }
}
