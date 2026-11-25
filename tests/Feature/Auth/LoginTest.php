<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Log;
use Tests\FeatureTestCase;

final class LoginTest extends FeatureTestCase
{
    use DatabaseMigrations {
        runDatabaseMigrations as protected runVerifiedDatabaseMigrations;
    }

    public function runDatabaseMigrations(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('mongodb', config('database.default'));
        $this->assertSame(
            'myjamjar_testing',
            new User()->getConnection()->getDatabaseName(),
        );

        $this->runVerifiedDatabaseMigrations();
    }

    public function test_client_can_log_in(): void
    {
        Log::info('Showing the Auth response: ');

        $this->seed(DatabaseSeeder::class);

        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
        ])->postJson('/api/v1/auth/login', [
            'email' => 'client-1@example.com',
            'password' => UserSeeder::CLIENT_PASSWORD,
        ]);

        Log::info('Showing the Auth response: ', ['response' => $response]);

        $response->assertOk()->assertJsonStructure(['token']);
    }

    public function test_login_remains_rate_limited_without_workspace_context(): void
    {
        User::factory()->create([
            'email' => 'user@example.com',
            'password' => 'password',
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
                ->postJson('/api/v1/auth/login', [
                    'email' => 'user@example.com',
                    'password' => 'wrong-password',
                ])
                ->assertUnprocessable();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->postJson('/api/v1/auth/login', [
                'email' => 'user@example.com',
                'password' => 'wrong-password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }
}
