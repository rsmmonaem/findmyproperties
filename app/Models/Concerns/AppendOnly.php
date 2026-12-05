<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Enforces append-only immutability at the Eloquent model layer.
 */
trait AppendOnly
{
    public static function bootAppendOnly(): void
    {
        static::creating(function ($model): void {
            if ($model->getAttribute('created_at') === null) {
                $model->setAttribute('created_at', now());
            }
        });

        static::updating(function ($model): void {
            throw new LogicException(sprintf('%s is append-only and cannot be updated.', class_basename($model)));
        });

        static::deleting(function ($model): void {
            throw new LogicException(sprintf('%s is append-only and cannot be deleted.', class_basename($model)));
        });
    }
}
