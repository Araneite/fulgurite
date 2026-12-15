<?php

namespace App\Enums\Secrets;

enum SecretRefUsage: string
{
    case privateKey = 'private_key';
    case repositoryPassword = 'repo_password';
    case sudoPassword = 'sudo_password';
    
    public function labelKey(): string {
        return match($this) {
            self::privateKey => 'secrets/usages.private_key',
            self::repositoryPassword => 'secrets/usages.repository_password',
            self::sudoPassword => 'secrets/usages.sudo_password',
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
            fn (self $usage)=> [
                'label'=> $usage->labelKey(),
                'value'=> $usage->label(),
            ],
            self::cases()
        );
    }
}
