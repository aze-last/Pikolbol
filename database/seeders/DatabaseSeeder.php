<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->createUserIfAbsent(
            User::factory()->admin(),
            'Admin User',
            '+639170000001',
            'admin@pikolbol.test',
        );

        $this->createUserIfAbsent(
            User::factory()->staff(),
            'Staff User',
            '+639170000002',
            'staff@pikolbol.test',
        );

        $this->createUserIfAbsent(
            User::factory(),
            'Player User',
            '+639170000003',
            'player@pikolbol.test',
        );

        $this->call(VenueSeeder::class);

        $this->call(DemoBookingsSeeder::class);
    }

    /**
     * Create a seeded user account only when its phone number is not taken yet.
     */
    private function createUserIfAbsent(UserFactory $factory, string $name, string $phone, string $email): void
    {
        if (User::query()->where('phone', $phone)->doesntExist()) {
            $factory->create([
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
            ]);
        }
    }
}
