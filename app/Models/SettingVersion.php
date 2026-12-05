<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SettingVersion extends Model
{
    use AppendOnly;
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'platform_setting_id',
        'version',
        'old_value',
        'new_value',
        'changed_by',
        'reason',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
