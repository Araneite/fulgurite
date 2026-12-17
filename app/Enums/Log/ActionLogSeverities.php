<?php

namespace App\Enums\Log;

enum ActionLogSeverities: string
{
    case info = 'info'; 
    case success = 'success';
    case failure = 'failure';
    case warning = 'warning';
    case error = 'error';
    case critical = 'critical';
    
    public function labelKey(): string {
        return match ($this) {
            self::info => 'logs/action/severities.info',
            self::success => 'logs/action/severities.success',
            self::failure => 'logs/action/severities.failure',
            self::warning => 'logs/action/severities.warning',
            self::error => 'logs/action/severities.error',
            self::critical => 'logs/action/severities.critical',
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
            fn (self $severity) => [
                'label'=> $severity->labelKey(),
                'value'=> $severity->value
            ],
            self::cases()
        );
    }
}
