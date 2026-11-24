<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Issued financial documents and ledger rows are never destructively edited or deleted.
 * Corrections go through credit notes, reversal entries and adjustment entries.
 * Models may whitelist operational columns (e.g. pdf_path, status) via $mutableAfterCreate.
 */
trait Immutable
{
    public static function bootImmutable(): void
    {
        static::updating(function ($model) {
            $allowed = property_exists($model, 'mutableAfterCreate') ? $model->mutableAfterCreate : [];
            $dirty = array_diff(array_keys($model->getDirty()), array_merge($allowed, ['updated_at']));
            if ($dirty) {
                throw new LogicException(class_basename($model).' is immutable; cannot change: '.implode(', ', $dirty));
            }
        });
        static::deleting(function ($model) {
            throw new LogicException(class_basename($model).' records cannot be deleted.');
        });
    }
}
