<?php

namespace App\Enums\Log;

enum RestoreLogStatus: string
{
    case pending = 'pending';
    case running = 'running';
    case success = 'success';
    case failed = 'failed';
    case canceled = 'canceled';
    
    public function labelKey(): string {
        return match ($this) {
            self::pending => 'logs/restore/status.pending',
            self::running => 'logs/restore/status.running',
            self::success => 'logs/restore/status.success',
            self::failed => 'logs/restore/status.failed',
            self::canceled => 'logs/restore/status.canceled',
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
            fn (self $status) => [
                'label'=> $status->label(),
                'value'=> $status->value
            ],
            self::cases()
        );
    }
}
