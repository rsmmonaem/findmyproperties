<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyDocument extends Model
{
    use HasUuids;

    protected $fillable = [
        'property_id',
        'uploaded_by',
        'document_type',
        'storage_disk',
        'storage_key',
        'original_filename',
        'mime_type',
        'file_size_bytes',
        'verification_status',
        'verified_by',
        'verified_at',
        'reviewer_notes',
    ];

    protected $hidden = [
        'storage_key',
    ];

    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'verified_at' => 'datetime',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
