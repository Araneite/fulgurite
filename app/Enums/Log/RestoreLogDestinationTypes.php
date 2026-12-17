<?php

namespace App\Enums\Log;

enum RestoreLogDestinationTypes: string
{
    case local = 'local';
    case remote = 'remote';
    case download = 'download';
    
    public function labelKey(): string {
        return match ($this) {
            self::local => 'logs/restore/destination-types.local',
            self::remote => 'logs/restore/destination-types.remote',
            self::download => 'logs/restore/destination-types.download',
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
            fn (self $destType)=> [
                'label'=> $destType->label(),
                'value'=> $destType->value
            ],
            self::cases()
        );
    }
}
