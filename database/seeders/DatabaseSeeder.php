<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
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
        // Run other seeders
        $this->call([
            UserSeeder::class,
            TaskSeeder::class,
            ProjectSeeder::class,
        ]);

        // Create users
        $users = User::factory(5)->create();

        // Create projects
        $projects = Project::factory(3)->create();

        // Create tasks and randomly assign them to a user and a project
        Task::factory(15)->create([
            "assigned_to" => fn() => $users->random()->id,
            "project_id" => fn() => $projects->random()->id,
        ]);
    }
}
