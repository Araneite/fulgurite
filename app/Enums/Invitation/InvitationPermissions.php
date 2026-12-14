<?php

namespace App\Enums\Invitation;

enum InvitationPermissions: string
{
    // Invitations permission - Each permission is related to roles scope
    case view = 'invites:view'; // View one invitation
    case list = 'invites:list'; // View many invitations
    case send = 'invites:send'; // Send/resend an invitation to the related user e-mail
    case create = 'invites:create'; // Create and invite a new user
    case renew = 'invites:renew'; // Renew expiration date
    case revoke = 'invites:revoke'; // Revoke an invitation
    case delete = 'invites:delete'; // Delete an invitations
    case restore = 'invites:restore'; // Restore a deleted invitation from soft delete
    case forceDelete = 'invites:force-delete'; // Delete permanently an invitation
    
    public function labelKey(): string {
        return match ($this) {
            self::view => 'invitations/permissions.view',
            self::list => 'invitations/permissions.list',
            self::create => 'invitations/permissions.create',
            self::renew => 'invitations/permissions.renew',
            self::revoke => 'invitations/permissions.revoke',
            self::delete => 'invitations/permissions.delete',
            self::restore => 'invitations/permissions.restore',
            self::forceDelete => 'invitations/permissions.force-delete',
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
            fn (self $permission)=> [
                'label'=> $permission->label(),
                'value'=> $permission->value,
            ],
            self::cases()
        );
    }
}
