<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public const CLIENT_EMAIL = 'client@example.com';

    public const CLIENT_PASSWORD = 'password';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => self::CLIENT_EMAIL],
            [
                'name' => 'Test Client',
                'email' => self::CLIENT_EMAIL,
                'password' => self::CLIENT_PASSWORD,
            ],
        );

        User::factory()->count(4)->create();
    }
}
