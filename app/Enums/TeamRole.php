<?php

declare(strict_types=1);

namespace App\Enums;

/** A user's place in a business account. Owners and admins see every team order and invoice. */
enum TeamRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Member = 'member';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Member => 'Member',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Owner => 'Manages the company, the team and billing.',
            self::Admin => 'Sees every team order and invoice, and manages the team.',
            self::Member => 'Places orders and sees their own orders.',
        };
    }

    public function managesTeam(): bool
    {
        return $this !== self::Member;
    }

    /** Roles an owner or admin can give in an invitation. */
    public static function invitable(): array
    {
        return [self::Admin, self::Member];
    }
}
