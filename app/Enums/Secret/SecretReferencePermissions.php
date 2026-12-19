<?php

namespace App\Enums\Secret;

enum SecretReferencePermissions: string
{
    case view = 'secretReferences:view';

    public function labelKey(): string
    {
        return 'secretReferences/permissions.'.$this->name;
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
