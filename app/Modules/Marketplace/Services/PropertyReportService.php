<?php

declare(strict_types=1);

namespace App\Modules\Marketplace\Services;

use App\Models\Property;
use App\Models\ReportComplaint;
use App\Models\User;

class PropertyReportService
{
    public function reportProperty(
        Property $property,
        string $reason,
        ?string $description,
        ?User $reporter = null,
    ): ReportComplaint {
        return ReportComplaint::create([
            'reporter_user_id' => $reporter?->id,
            'reportable_type' => Property::class,
            'reportable_id' => $property->id,
            'reason' => $reason,
            'description' => $description,
            'status' => 'open',
        ]);
    }
}
