<?php

namespace App\Enums\Job;

enum JobScheduleFrequencyTypes: string
{
    case interval = 'interval';
    case daily = 'daily';
    case weekly = 'weekly';
    case monthly = 'monthly';
    
    public function labelKey(): string {
        return match ($this) {
            self::interval => 'jobs/schedule/types.interval',
            self::daily => 'jobs/schedule/types.daily',
            self::weekly => 'jobs/schedule/types.weekly',
            self::monthly => 'jobs/schedule/types.monthly',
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
                'label' => $type->label(),
                'value'=> $type->value,
            ],
            self::cases()
        );
    }
}
