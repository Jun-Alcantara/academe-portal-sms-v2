<?php

namespace App\Enums;

/**
 * The kinds of thing the staff history records.
 */
enum StaffAction: string
{
    case Invited = 'invited';
    case InviteResent = 'invite_resent';
    case Joined = 'joined';
    case DetailsChanged = 'details_changed';
    case AvatarChanged = 'avatar_changed';
    case RolesChanged = 'roles_changed';
    case Deactivated = 'deactivated';
    case Reactivated = 'reactivated';

    /**
     * How the event reads in the history, after the actor's name.
     */
    public function label(): string
    {
        return match ($this) {
            self::Invited => 'Invited',
            self::InviteResent => 'Resent the invite',
            self::Joined => 'Accepted the invite',
            self::DetailsChanged => 'Changed details',
            self::AvatarChanged => 'Changed the profile picture',
            self::RolesChanged => 'Changed roles',
            self::Deactivated => 'Deactivated',
            self::Reactivated => 'Reactivated',
        };
    }
}
