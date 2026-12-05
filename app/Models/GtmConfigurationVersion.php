<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class GtmConfigurationVersion extends Model
{
    use AppendOnly;
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'gtm_configuration_id',
        'version',
        'snapshot',
        'changed_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
