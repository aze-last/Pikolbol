<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UsersSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_has_expected_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'id',
            'name',
            'phone',
            'email',
            'role',
            'skill_level',
            'is_active',
            'password',
        ]));
    }

    public function test_user_factory_defaults_to_active_player_with_normalized_phone(): void
    {
        $user = User::factory()->create();

        $this->assertSame(UserRole::Player, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertStringStartsWith('+639', $user->phone);
    }

    public function test_multiple_users_can_have_null_email(): void
    {
        $first = User::factory()->create(['email' => null]);
        $second = User::factory()->create(['email' => null]);

        $this->assertNull($first->email);
        $this->assertNull($second->email);
    }

    public function test_creating_two_users_with_same_phone_throws_query_exception(): void
    {
        User::factory()->create(['phone' => '+639171234567']);

        $this->expectException(QueryException::class);

        User::factory()->create(['phone' => '+639171234567']);
    }

    public function test_factory_states_set_expected_attributes(): void
    {
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff()->create();
        $inactive = User::factory()->inactive()->create();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue($admin->is_active);

        $this->assertSame(UserRole::Staff, $staff->role);
        $this->assertTrue($staff->is_active);

        $this->assertFalse($inactive->is_active);
    }

    public function test_database_seeder_creates_at_least_one_user_of_each_role_with_valid_phones(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach ([UserRole::Admin, UserRole::Staff, UserRole::Player] as $role) {
            $users = User::query()->where('role', $role)->get();

            $this->assertTrue($users->isNotEmpty(), "Expected at least one {$role->value} user.");

            foreach ($users as $user) {
                $this->assertMatchesRegularExpression('/^\+63\d{10}$/', $user->phone);
            }
        }
    }
}
