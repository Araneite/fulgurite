<?php

namespace App\Enums\Job;

enum JobJobableType: string
{
    case backup = 'backup';
    case copy = 'copy';
    
    public function labelKey(): string {
        return match ($this) {
            self::backup => 'jobs/types.backup',
            self::copy => 'jobs/types.copy',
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
            fn (self $type) => [
                'label' => $type->label(),
                'value' => $type->value,
            ],
            self::cases()
        );
    }
}
