<?php

namespace App\Enums\Host;

enum HostPermissions: string
{
    case view = 'hosts:view';
    case list = 'hosts:list';
    case create = 'hosts:create';
    case update = 'hosts:update';
    case delete = 'hosts:delete';
    case restore = 'hosts:restore';
    case forceDelete = 'hosts:force-delete';
    case testConnection = 'hosts:test-connection';
    
    public function labelKey(): string {
        return match ($this) {
            self::view => 'hosts/permissions.view',
            self::list => 'hosts/permissions.list',
            self::create => 'hosts/permissions.create',
            self::update => 'hosts/permissions.update',
            self::delete => 'hosts/permissions.delete',
            self::restore => 'hosts/permissions.restore',
            self::forceDelete => 'hosts/permissions.force-delete',
            self::testConnection => 'hosts/permissions.test-connection',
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
