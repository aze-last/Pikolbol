<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_user_role_backed_string_values(): void
    {
        $this->assertSame('player', UserRole::Player->value);
        $this->assertSame('staff', UserRole::Staff->value);
        $this->assertSame('admin', UserRole::Admin->value);
    }

    public function test_player_user_is_neither_admin_nor_staff_or_admin(): void
    {
        $user = new User(['role' => UserRole::Player]);

        $this->assertFalse($user->isAdmin());
        $this->assertFalse($user->isStaffOrAdmin());
    }

    public function test_staff_user_is_not_admin_but_is_staff_or_admin(): void
    {
        $user = new User(['role' => UserRole::Staff]);

        $this->assertFalse($user->isAdmin());
        $this->assertTrue($user->isStaffOrAdmin());
    }

    public function test_admin_user_is_admin_and_staff_or_admin(): void
    {
        $user = new User(['role' => UserRole::Admin]);

        $this->assertTrue($user->isAdmin());
        $this->assertTrue($user->isStaffOrAdmin());
    }
}
