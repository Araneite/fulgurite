<?php

namespace App\Enums\Log;

enum RestoreLogTypes: string
{
    case full = 'full';
    case partial = 'partial';
    
    public function labelKey(): string {
        return match ($this) {
            self::full => 'logs/restore/types.full',
            self::partial => 'logs/restore/types.partial',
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
            fn (self $type)=> [
                'label'=> $type->label(),
                'value'=> $type->value
            ],
            self::cases()
        );
    }
}
