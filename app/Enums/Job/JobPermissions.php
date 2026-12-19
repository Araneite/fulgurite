<?php

namespace App\Enums\Job;

enum JobPermissions: string
{
    case view = 'jobs:view';
    case list = 'jobs:list';
    case run = 'jobs:run';
    case enable = 'jobs:enable';
    case disable = 'jobs:disable';
    case create = 'jobs:create';
    case update = 'jobs:update';
    case delete = 'jobs:delete';
    case restore = 'jobs:restore';
    case forceDelete = 'jobs:force-delete';
    
    public function labelKey(): string {
        return match ($this) {
            self::view => 'jobs/permissions.view',
            self::list => 'jobs/permissions.list',
            self::run => 'jobs/permissions.run',
            self::enable => 'jobs/permissions.enable',
            self::disable => 'jobs/permissions.disable',
            self::create => 'jobs/permissions.create',
            self::update => 'jobs/permissions.update',
            self::delete => 'jobs/permissions.delete',
            self::restore => 'jobs/permissions.restore',
            self::forceDelete => 'jobs/permissions.force-delete',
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
