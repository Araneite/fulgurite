<?php

namespace App\Enums\Log;

enum RestoreLogOverwritePolicy: string
{
    case skip = 'skip';
    case overwrite = 'overwrite';
    case rename = 'rename';
    
    public function labelKey(): string {
        return match ($this) {
            self::skip => 'logs/restore/overwrite-policy.skip',
            self::overwrite => 'logs/restore/overwrite-policy.overwrite',
            self::rename => 'logs/restore/overwrite-policy.rename',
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
            fn (self $overwrite)=> [
                'label'=> $overwrite->label(),
                'value'=> $overwrite->value
            ],
            self::cases()
        );
    }
}
