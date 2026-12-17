<?php

namespace App\Enums\Job;

enum JobRunTriggerTypes: string
{
    case schedule = 'schedule';
    case manual = 'manual';
    case retry = 'retry';
    case system = 'system';
    
    public function labelKey(): string {
        return match ($this) {
            self::schedule => 'jobs/runs/trigger-types.schedule',
            self::manual => 'jobs/runs/trigger-types.manual',
            self::retry => 'jobs/runs/trigger-types.retry',
            self::system => 'jobs/runs/trigger-types.system',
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
                'label'=> $type->label(),
                'value'=> $type->value
            ],
            self::cases()
        );
    }
}
