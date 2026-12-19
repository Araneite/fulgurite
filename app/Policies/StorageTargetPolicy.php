<?php

namespace App\Policies;

use App\Models\Repository;
use App\Models\StorageTarget;
use App\Models\User;

class StorageTargetPolicy
{
    public function view(User $user, StorageTarget $target): bool
    {
        if ($target->target_type === 'host_mount' && $target->owner_type === $user->getMorphClass()) {
            return $user->is($target->owner);
        }

        $repository = $this->repository($target);

        return $repository !== null && $user->can('view', $repository);
    }

    public function attachToRepository(User $user, Repository $repository): bool
    {
        return $repository->exists && !$repository->trashed() && $user->can('update', $repository);
    }

    public function update(User $user, StorageTarget $target, array $changes = []): bool
    {
        $repository = $this->repository($target);

        return $repository !== null
            && array_diff(array_keys($changes), ['path', 'label', 'backend_type']) === []
            && $user->can('update', $repository);
    }

    private function repository(StorageTarget $target): ?Repository
    {
        if ($target->target_type !== 'repo_path' || $target->owner_type !== (new Repository)->getMorphClass()) {
            return null;
        }

        return $target->owner()->first();
    }
}
