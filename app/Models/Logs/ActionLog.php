<?php

namespace App\Models\Logs;

use App\Enums\ActionLog\ActionLogPermissions;
use App\Models\AuditIdentityLink;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;
use App\Traits\HasApiPagination;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'user_role',
    'severity', 'action', 'description',
    'target_type', 'target_id',
    'ip_address', 'user_agent', 'url', 'method',
    'metadata', 'created_at'
])]
class ActionLog extends Model
{
    use HasApiPagination, HasFactory;
    
    protected $table = 'fg_action_logs';
    
    public $timestamps = false;
    
    public function casts(): array {
        return [
            'user_id' => 'int',
            'target_id' => 'int',
            'metadata' => 'array',
            'created_at' => 'timestamp',
        ];
    }
    
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function target() {
        return $this->morphTo();
    }
    
    public function getTranslateDescription(?string $locale = null): ?string {
        if (!$this->description) return null;
        return trans($this->description, $this->metadata ?? [], $locale);
    }

    public function auditIdentityLink() {
        return $this->hasOne(AuditIdentityLink::class, "action_log_id");
    }
    
    public function projects(): BelongsToMany {
        return $this->belongsToMany(Project::class, 'fg_action_log_projects', 'action_log_id', 'project_id');
    }
    
    public function projectsAtAction(): HasMany {
        return $this->hasMany(ActionLogProject::class, 'action_log_id');
    }
    
    public function resolveProject(?string $context = null): ?ActionLogProject {
        $this->loadMissing('projectsAtAction');
        
        $links = $context === null
            ? $this->projectsAtAction
            : $this->projectsAtAction->where('context', $context);
        
        return $links->count() === 1 ? $links->first() : null;
    }
    
    #[Scope]
    public function listableBy(Builder $query, User $user): void {
        $permissions = app(PermissionChecker::class);
        $permission = ActionLogPermissions::list->value;
        
        if ($permissions->hasSystemPermission($user, $permission)) return;
        
        $projectIds = $permissions->authorizedProjectIds($user, $permission);
        
        if ($projectIds === []) {
            $query->whereRaw('1 = 0');
            
            return;
        }
        
        $query->has('projectsAtAction')
            ->whereDoesntHave(
                'projectsAtAction',
                 fn (Builder $links) => $links->whereNotIn('project_id_snapshot', $projectIds)
            );
    }
}
