<?php

namespace App\Enums\ActionLog;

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
            self::info => 'actionsLogs/severities.info',
            self::success => 'actionsLogs/severities.success',
            self::failure => 'actionsLogs/severities.failure',
            self::warning => 'actionsLogs/severities.warning',
            self::error => 'actionsLogs/severities.error',
            self::critical => 'actionsLogs/severities.critical',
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
