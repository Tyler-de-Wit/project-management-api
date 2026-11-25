<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\WorkspaceContext;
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
        $workspace = app(WorkspaceContext::class)->idOrFail();
        $workspaceId = substr($workspace, 10);

        $email = "client-{$workspaceId}@example.com";

        User::updateOrCreate(
            ['email' => $email, 'workspace_id' => $workspace],
            [
                'name' => 'Test Client',
                'email' => $email,
                'password' => self::CLIENT_PASSWORD,
            ],
        );

        User::factory()->count(4)->create();
    }
}
