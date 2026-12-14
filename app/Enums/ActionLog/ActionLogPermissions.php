<?php

namespace App\Enums\ActionLog;

enum ActionLogPermissions: string
{
    // ActionLog permissions - Each permission is related to roles scope
    case list = 'actionLogs:list'; // View many action logs
    case view = 'actionLogs:view'; // View one specific action log
    case archive = 'actionLogs:archive'; // Archive an action log
    case bulkArchive = 'actionLogs:bulk-archive'; // Archive many action logs
    case delete = 'actionLogs:delete'; // Delete action log permanently
    case bulkDelete = 'actionLogs:bulk-delete'; // Delete many action logs permanently
    
    public function labelKey(): string {
        return match($this) {
            self::list => 'actionLogs/permissions.list',
            self::view => 'actionLogs/permissions.view',
            self::archive => 'actionLogs/permissions.archive',
            self::bulkArchive => 'actionLogs/permissions.bulk-archive',
            self::delete => 'actionLogs/permissions.delete',
            self::bulkDelete => 'actionLogs/permissions.bulk-delete',
        };
    }
    
    public function label(): string {
        return trans($this->labelKey());
    }
    
    public static function values(): array {
        return array_column(self::cases(), 'value');
    }
    
    public static function options(): array {
        return array_map(
            fn (self $permission)=> [
                'label'=> $permission->labelKey(),
                'value'=> $permission->value,
            ], 
            self::cases()
        );
    }
}
