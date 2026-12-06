<?php

namespace App\Enums;

enum UserRole: string
{
    case Player = 'player';
    case Staff = 'staff';
    case Admin = 'admin';
}
