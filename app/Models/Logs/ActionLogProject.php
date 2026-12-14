<?php

namespace App\Models\Logs;

use App\Models\Project;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'project_id', 'project_id_snapshot',
    'project_name_snapshot', 'context'
])]
class ActionLogProject extends Model {
    protected $table = 'fg_action_log_projects';
    
    public $timestamps = false;
    
    public function project(): BelongsTo {
        return $this->belongsTo(Project::class)->withTrashed();
    }
}


