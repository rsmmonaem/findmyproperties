<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformSetting extends Model
{
    use HasUuids;

    protected $fillable = [
        'group',
        'key',
        'value',
        'value_type',
        'is_public',
        'current_version',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SettingVersion::class)->orderByDesc('version');
    }
}
