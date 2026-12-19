<?php

namespace App\Enums\Job;

enum JobSchedulePermissions: string
{
    case view = 'jobSchedules:view';
    case list = 'jobSchedules:list';
    case create = 'jobSchedules:create';
    case update = 'jobSchedules:update';
    case enable = 'jobSchedules:enable';
    case disable = 'jobSchedules:disable';
    case attachJob = 'jobSchedules:attach-job';
    case detachJob = 'jobSchedules:detach-job';

    public function labelKey(): string
    {
        return match ($this) {
            self::view => 'jobSchedules/permissions.view',
            self::list => 'jobSchedules/permissions.list',
            self::create => 'jobSchedules/permissions.create',
            self::update => 'jobSchedules/permissions.update',
            self::enable => 'jobSchedules/permissions.enable',
            self::disable => 'jobSchedules/permissions.disable',
            self::attachJob => 'jobSchedules/permissions.attach-job',
            self::detachJob => 'jobSchedules/permissions.detach-job',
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
