<?php

namespace App\Enums\Repository;

enum RepositoryPermissions: string
{
    case view = 'repositories:view';
    case list = 'repositories:list';
    case create = 'repositories:create';
    case update = 'repositories:update';
    case delete = 'repositories:delete';
    case restore = 'repositories:restore';
    case forceDelete = 'repositories:force-delete';
    case restoreSnapshot = 'repositories:restore-snapshot';
    
    public function labelKey(): string {
        return match ($this) {
            self::view => 'repositories/permissions.view',
            self::list => 'repositories/permissions.list',
            self::create => 'repositories/permissions.create',
            self::update => 'repositories/permissions.update',
            self::delete => 'repositories/permissions.delete',
            self::restore => 'repositories/permissions.restore',
            self::forceDelete => 'repositories/permissions.forceDelete',
            self::restoreSnapshot => 'repositories/permissions.restore-snapshot',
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
                'label'=> $permission->label(),
                'value'=> $permission->value
            ],
            self::cases()
        );
    }
}
