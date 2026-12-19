<?php

namespace App\Enums\Job;

enum JobRunPermissions: string
{
    case list = 'jobRuns:list';
    case view = 'jobRuns:view';

    public function labelKey(): string
    {
        return 'jobRuns/permissions.'.substr($this->value, strlen('jobRuns:'));
    }

    public function label(): string
    {
        return trans($this->labelKey());
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return array_map(fn (self $permission) => [
            'label' => $permission->label(),
            'value' => $permission->value,
        ], self::cases());
    }
}
