<?php

namespace App\Enums\Log;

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
            self::list => 'logs/action/permissions.list',
            self::view => 'logs/action/permissions.view',
            self::archive => 'logs/action/permissions.archive',
            self::bulkArchive => 'logs/action/permissions.bulk-archive',
            self::delete => 'logs/action/permissions.delete',
            self::bulkDelete => 'logs/action/permissions.bulk-delete',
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
