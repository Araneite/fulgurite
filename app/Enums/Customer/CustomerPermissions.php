<?php

namespace App\Enums\Customer;

enum CustomerPermissions: string
{
    case view = 'customers:view';
    case list = 'customers:list';
    case create = 'customers:create';
    case update = 'customers:update';
    case delete = 'customers:delete';
    case restore = 'customers:restore';
    case forceDelete = 'customers:force-delete';
    
    public function labelKey(): string {
        return match ($this) {
            self::view => 'customers/permissions.view',
            self::list => 'customers/permissions.list',
            self::create => 'customers/permissions.create',
            self::update => 'customers/permissions.update',
            self::delete => 'customers/permissions.delete',
            self::restore => 'customers/permissions.restore',
            self::forceDelete => 'customers/permissions.force-delete',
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
                'value'=> $permission->value,
            ],
            self::cases()
        );
    }
}
