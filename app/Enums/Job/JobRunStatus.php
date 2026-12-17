<?php

namespace App\Enums\Job;

enum JobRunStatus: string
{
    case success = 'complete';
    case failed = 'failed';
    case pending = 'pending';
    case running = 'running';
    case canceled = 'canceled';
    
    public function labelKey(): string {
        return match ($this) {
            self::success => 'jobs/runs/status.success',
            self::failed => 'jobs/runs/status.failed',
            self::pending => 'jobs/runs/status.pending',
            self::running => 'jobs/runs/status.running',
            self::canceled => 'jobs/runs/status.canceled',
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
            fn (self $status)=> [
                'label'=> $status->label(),
                'value'=> $status->value
            ],
            self::cases()
        );
    }
}
