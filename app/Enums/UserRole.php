<?php

namespace App\Enums;

enum UserRole: string
{
    case Seeker = 'seeker';
    case Recruiter = 'recruiter';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Seeker => 'Pencari Kerja',
            self::Recruiter => 'Recruiter / Perusahaan',
            self::Admin => 'Administrator',
        };
    }
}
