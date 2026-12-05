<?php

namespace App\Models;

use App\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserStatusHistory extends Model
{
    use AppendOnly;
    use HasUuids;

    public $timestamps = false;

    protected $table = 'user_status_history';

    protected $fillable = [
        'user_id',
        'from_status',
        'to_status',
        'reason',
        'actor_user_id',
        'ip_address',
        'sessions_revoked',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'sessions_revoked' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
