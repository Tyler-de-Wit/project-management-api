<?php

declare(strict_types=1);

use App\Models\Attachment;
use App\Models\ChecklistItem;
use App\Models\Comment;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;

uses(DatabaseMigrations::class);

it('seeds a complete isolated set of data into every configured workspace', function (): void {
    // Arrange two workspaces and clear the current workspace context
    config()->set('database.workspaces', 2);
    $context = app(WorkspaceContext::class);
    $context->set(null);

    // Act by running the database seeder
    $this->seed(DatabaseSeeder::class);

    // Assert both workspaces were created and the original context was restored
    expect($context->id())->toBeNull();
    expect(Workspace::query()->count())->toBe(2);

    // Check the resources and relationships in each workspace
    foreach ([1, 2] as $number) {
        $id = "workspace-{$number}";
        $context->set($id);

        // Assert the workspace contains a complete set of resources
        expect(User::query()->where('workspace_id', $id)->count())->toBe(5)
            ->and(Project::count())->toBe(3)
            ->and(Task::count())->toBe(20)
            ->and(Milestone::count())->toBe(8)
            ->and(ChecklistItem::count())->toBe(16)
            ->and(Comment::count())->toBe(14)
            ->and(Tag::count())->toBe(14)
            ->and(Attachment::count())->toBe(4);

        // Assert tasks reference projects, users and tags in the same workspace
        foreach (Task::all() as $task) {
            expect(Project::find($task->project_id))->not->toBeNull()
                ->and(User::query()->where('workspace_id', $id)->whereKey($task->assigned_to)->exists())->toBeTrue();

            foreach ($task->tag_ids ?? [] as $tagId) {
                expect(Tag::find($tagId))->not->toBeNull();
            }
        }

        // Assert milestones and checklist items reference local resources
        foreach (Milestone::all() as $milestone) {
            expect(Project::find($milestone->project_id))->not->toBeNull();
        }

        foreach (ChecklistItem::all() as $item) {
            expect(Task::find($item->task_id))->not->toBeNull();
        }

        // Assert attachments reference local tasks and users
        foreach (Attachment::all() as $attachment) {
            expect(Task::find($attachment->attachmentable_id))->not->toBeNull()
                ->and(User::query()->where('workspace_id', $id)->whereKey($attachment->uploaded_by)->exists())->toBeTrue();
        }

        // Assert comments reference local users and commentable resources
        foreach (Comment::all() as $comment) {
            $target = $comment->commentable_type === 'task'
                ? Task::find($comment->commentable_id)
                : Project::find($comment->commentable_id);

            expect($target)->not->toBeNull()
                ->and(User::query()->where('workspace_id', $id)->whereKey($comment->user_id)->exists())->toBeTrue();
        }

        // Assert the seeded client can log in to its workspace
        $emailId = substr($id, 10);
        $email = "client-{$emailId}@example.com";

        $this->withHeader('X-Workspace', $id)
            ->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'password'])
            ->assertOk();
    }
});

it('rejects an invalid workspace count', function (): void {
    // Arrange an invalid workspace count
    config()->set('database.workspaces', 0);

    // Assert the seeder rejects the configuration
    expect(fn () => $this->seed(DatabaseSeeder::class))->toThrow(InvalidArgumentException::class);
});
