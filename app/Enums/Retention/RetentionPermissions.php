<?php

namespace App\Enums\Retention;

enum RetentionPermissions: string
{
    case list = 'retentionPolicies:list';
    case view = 'retentionPolicies:view';
    case create = 'retentionPolicies:create';
    case update = 'retentionPolicies:update';
    case useInJob = 'retentionPolicies:use-in-job';
    case overrideInJob = 'retentionPolicies:override-in-job';

    public function labelKey(): string
    {
        return 'retentionPolicies/permissions.'.substr($this->value, strlen('retentionPolicies:'));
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
