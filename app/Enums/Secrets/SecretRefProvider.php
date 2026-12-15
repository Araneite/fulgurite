<?php

namespace App\Enums\Secrets;

enum SecretRefProvider: string
{
    case infisical = 'infisical';
    case local = 'local';
    
    public function labelKey(): string {
        return match($this) {
            self::infisical => 'secrets/providers.infisical',
            self::local => 'secrets/providers.local',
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
            fn (self $provider)=> [
                'label' => $provider->label(),
                'value'=> $provider->value
            ],
            self::cases()
        );
    }
}
