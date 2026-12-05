<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'full_name_bn',
        'nid_number_masked',
        'whatsapp_number',
        'occupation',
        'bio',
        'city',
        'preferences_json',
    ];

    protected function casts(): array
    {
        return [
            'preferences_json' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
