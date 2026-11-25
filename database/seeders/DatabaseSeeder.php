<?php

namespace Database\Seeders;

use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Validate the workspace count from the configuration
        $count = filter_var(config('database.workspaces'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($count === false) {
            throw new InvalidArgumentException('SEED_WORKSPACE_COUNT must be a positive integer.');
        }

        // Store the current workspace context
        $context = app(WorkspaceContext::class);
        $previousWorkspace = $context->id();

        // Seed the specified number of workspaces and their related data
        try {
            for ($number = 1; $number <= $count; $number++) {
                $id = "workspace-{$number}";
                Workspace::query()->firstOrCreate(['_id' => $id], ['name' => "Workspace {$number}"]);
                $context->set($id);

                // Call the individual seeders for each workspace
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
        } finally {
            $context->set($previousWorkspace);
        }
    }
}
