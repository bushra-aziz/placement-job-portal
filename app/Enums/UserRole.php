<?php

namespace App\Enums;

enum UserRole: string
{
    case Candidate = 'candidate';
    case Employer = 'employer';
    case Admin = 'admin';

    /**
     * Roles a visitor may choose on the public registration form.
     * Admin is deliberately excluded: admins are created by seeders or other admins only.
     *
     * @return list<string>
     */
    public static function selfRegistrable(): array
    {
        return [self::Candidate->value, self::Employer->value];
    }
}
