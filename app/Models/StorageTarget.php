<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;

#[Fillable(['target_type', 'path', 'label', 'backend_type'])]
class StorageTarget extends Model
{
    protected $table = 'fg_storage_targets';

    protected static function booted(): void
    {
        static::creating(function (self $target): void {
            $target->created_by ??= Auth::id();
        });

        static::updating(function (self $target): void {
            if ($target->isDirty() && Auth::id() !== null) {
                $target->updated_by = Auth::id();
            }
        });
    }

    public function owner(): MorphTo
    {
        return $this->morphTo();
    }
}
