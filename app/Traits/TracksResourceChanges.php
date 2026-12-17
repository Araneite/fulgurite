<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

trait TracksResourceChanges
{
    use SoftDeletes {
        runSoftDelete as private runEloquentSoftDelete;
    }

    protected static function bootTracksResourceChanges(): void
    {
        static::creating(function (Model $model): void {
            $model->created_by ??= Auth::id();
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty() && Auth::id() !== null) {
                $model->updated_by = Auth::id();
            }
        });

        static::restoring(function (Model $model): void {
            $model->deleted_by = null;
        });
    }

    protected function runSoftDelete(): void
    {
        $this->getConnection()->transaction(function (): void {
            $this->deleted_by = Auth::id();
            $this->setKeysForSaveQuery($this->newModelQuery())->update([
                'deleted_by' => $this->deleted_by,
            ]);
            $this->syncOriginalAttribute('deleted_by');
            $this->runEloquentSoftDelete();
        });
    }
}
