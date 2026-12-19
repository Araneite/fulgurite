<?php

namespace App\Enums\Ssh;

enum SshHostTrustPermissions: string
{
    case list = 'sshHostTrusts:list';
    case view = 'sshHostTrusts:view';
    case approve = 'sshHostTrusts:approve';
    case reject = 'sshHostTrusts:reject';

    public function labelKey(): string
    {
        return 'sshHostTrusts/permissions.'.$this->name;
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
