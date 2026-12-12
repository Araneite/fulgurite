<?php

namespace App\Models;

use App\Enums\Invitation\InvitationPermissions;
use App\Enums\Role\RoleScopes;
use App\Services\Authorization\PermissionChecker;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

#[Fillable([
    'email', 'username', 'payload',
    'expires_at', 'accepted_at', 'revoked_at',
    'accepted_user_id', 'invited_by', 'created_at',
    'updated_at', 'deleted_at', 'token_hash', 'token', 'status'
])]
class Invitation extends Model
{
    use softDeletes, HasFactory;
    
    protected $table = 'fg_user_invitations';
    
    protected function casts(): array {
        return [
            'email' => 'string',
            'username'=> 'string',
            'payload' => 'array',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
            'accepted_user_id' => 'integer',
            'invited_by' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
            'token_hash'=> 'string',
            'token'=> 'encrypted:string',
            'status'=> 'string',
        ];
    }
    
    // === Shortcut functions ===
    public function inviter(): BelongsTo {
        return $this->belongsTo(User::class, 'invited_by');
    }
    
    public function accept(User $user): ?bool {
        return $this->update([
            'accepted_at' => now(),
            'status'=> 'accepted',
            'accepted_user_id'=> $user->id,
        ]);
    }
    
    public function revoke(User $user): ?bool {        
        return $this->update([
            'revoked_at'=> now(),
            'status'=> 'revoked',
        ]);
    }

    /**
     * Add the filter to scoped permission
     * An user with scoped permission can only view related invitations
     * 
     * @param Builder $query - Eloquent query builder pass automaticaly in arrow functions
     * @param User $user - Authenticated user who send the request
     * @return void
     */
    #[Scope]
    protected function listableBy(Builder $query, User $user): void
    {
        $permissions = app(PermissionChecker::class);
        $permission = InvitationPermissions::list->value;

        if ($permissions->hasSystemPermission($user, $permission)) {
            return;
        }

        $projectIds = $permissions->authorizedProjectIds($user, $permission);

        $roleIds = Role::query()
            ->where('scope', RoleScopes::Project->value)
            ->whereIn('project_id', $projectIds)
            ->pluck('id');

        if ($roleIds->isEmpty()) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where(function (Builder $query) use ($roleIds): void {
            foreach ($roleIds as $roleId) {
                $query->orWhereJsonContains('payload->roles', (int) $roleId)
                    ->orWhereJsonContains('payload->roles', (string) $roleId);
            }
        });
    }
    
    public function hasProject(): bool {
        return $this->payload['roles'] !== [];
    }

    /**
     * Get projects associated to projects by roles
     * 
     * @return Collection
     */
    public function resolveProjects(): Collection {
        $roleIds = $this->payload['roles'];
        
        return Role::query()
            ->whereIn('id', $roleIds)
            ->get()
            ->map(function (Role $role) {
                return $role->project;
            });
    }
}
