<?php

namespace App\Enums\ActionLog;

enum ActionLogProjectRelationContext: string
{
    case related = 'related'; // Cover ordinary actions
    case source = 'source'; // Distinct the source for move or copy actions
    case destination = 'destination'; // Distinct the destination fo move or copy actions
    
    public function labelKey(): string {
        return match($this) {
            self::related => 'actionsLogs/projectRelationContext.related',
            self::source => 'actionsLogs/projectRelationContext.source',
            self::destination => 'actionsLogs/projectRelationContext.destination',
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
            fn (self $context)=> [
                'label'=> $context->labelKey(),
                'value'=> $context->value
            ],
            self::cases()
        );
    }
}
