<?php

namespace Database\Seeders;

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
            ProjectSeeder::class,
            TagSeeder::class,
            TaskSeeder::class,
            ChecklistItemSeeder::class,
            MilestoneSeeder::class,
            CommentSeeder::class,
            AttachmentSeeder::class,
        ]);
    }
}
