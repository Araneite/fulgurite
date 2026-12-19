<?php

namespace App\Enums\Log;

enum RestoreLogPermissions: string
{
    case list = 'restoreLogs:list';
    case view = 'restoreLogs:view';

    public function labelKey(): string
    {
        return 'restoreLogs/permissions.'.substr($this->value, strlen('restoreLogs:'));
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
