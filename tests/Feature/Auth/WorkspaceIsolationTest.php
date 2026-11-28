<?php

declare(strict_types=1);

use App\Http\Payloads\Projects\NewProject;
use App\Jobs\Projects\CreateNewProject;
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
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Bus;

uses(DatabaseMigrations::class);

beforeEach(function (): void {
    // Arrange two workspaces and a user in the first workspace
    Workspace::query()->firstOrCreate(['_id' => 'workspace-1'], ['name' => 'First']);
    Workspace::query()->create(['_id' => 'workspace-2', 'name' => 'Second']);
    $this->user = User::factory()->create(['workspace_id' => 'workspace-1']);

    // Arrange resources belonging to the second workspace
    app(WorkspaceContext::class)->set('workspace-2');
    $this->otherUser = User::factory()->create(['workspace_id' => 'workspace-2']);
    $this->otherProject = Project::factory()->create(['name' => 'Other workspace project']);
    $this->otherTask = Task::factory()->create();
    $this->otherTag = Tag::factory()->create();
    $this->otherAttachment = Attachment::factory()->create();

    // Arrange resources and an access token for the first workspace
    app(WorkspaceContext::class)->set('workspace-1');
    $this->project = Project::factory()->create(['name' => 'Our workspace project']);
    $this->task = Task::factory()->create();
    $this->withToken($this->user->createToken('test')->plainTextToken);
});

it('requires the workspace header and checks membership', function (): void {
    // Assert missing and mismatched workspace headers are rejected
    $this->withoutHeader('X-Workspace')->getJson('/api/v1/projects')->assertBadRequest();

    $this->withHeader('X-Workspace', 'workspace-2')->getJson('/api/v1/projects')->assertForbidden();
});

it('filters collections and route model binding', function (): void {
    // Assert the collection only contains projects in the current workspace
    $this->getJson('/api/v1/projects')
        ->assertOk()
        ->assertSee('Our workspace project')
        ->assertDontSee('Other workspace project');

    // Assert resources in the other workspace cannot be accessed
    $this->getJson('/api/v1/projects/'.$this->otherProject->getKey())->assertNotFound();
    $this->deleteJson('/api/v1/tasks/'.$this->otherTask->getKey())->assertNotFound();
});

it('rejects foreign relationship identifiers', function (): void {
    // Arrange a fake bus to prevent jobs from being dispatched
    Bus::fake();

    // Assert foreign users and tags cannot be assigned to a task
    $this->postJson('/api/v1/tasks', [
        'name' => 'A task',
        'status' => 'todo',
        'assigned_to' => $this->otherUser->getKey(),
        'tag_ids' => [$this->otherTag->getKey()],
    ])->assertUnprocessable()->assertJsonValidationErrors(['assigned_to', 'tag_ids.0']);

    // Assert foreign tags cannot be synced to a task
    $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/tags', [
        'tag_ids' => [$this->otherTag->getKey()],
    ])->assertUnprocessable();

    // Assert foreign attachments cannot be synced to a task
    $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', [
        'attachment_ids' => [$this->otherAttachment->getKey()],
    ])->assertUnprocessable()->assertJsonValidationErrors(['attachment_ids.0']);

    // Assert a milestone cannot reference a foreign project
    $this->postJson('/api/v1/milestones', [
        'project_id' => $this->otherProject->getKey(),
        'title' => 'Milestone',
        'description' => 'Description',
        'due_date' => '2026-12-01',
    ])->assertUnprocessable()->assertJsonValidationErrors(['project_id']);
});

it('requires the correct workspace when logging in', function (): void {
    // Assert the user cannot log in to a different workspace
    $this->withoutToken()->withHeader('X-Workspace', 'workspace-2')
        ->postJson('/api/v1/auth/login', ['email' => $this->user->email, 'password' => 'password'])
        ->assertUnprocessable();

    // Assert the user can log in to their own workspace
    $this->withHeader('X-Workspace', 'workspace-1')
        ->postJson('/api/v1/auth/login', ['email' => $this->user->email, 'password' => 'password'])
        ->assertOk();
});

it('carries the workspace through queued jobs and restores the caller context', function (): void {
    // Arrange the second workspace as the current context
    $context = app(WorkspaceContext::class);
    $context->set('workspace-2');

    // Act by running the queued project creation job
    CreateNewProject::dispatchSync(
        new NewProject('Queued project', 'Description'),
    );

    // Assert the context is restored and the project belongs to the second workspace
    expect($context->id())->toBe('workspace-2');
    expect(Project::query()->where('name', 'Queued project')->exists())->toBeTrue();

    // Assert the project is hidden from the first workspace
    $context->set('workspace-1');
    expect(Project::query()->where('name', 'Queued project')->exists())->toBeFalse();
});

it('rejects a queued resource job with no workspace context', function (): void {
    // Arrange a missing workspace context
    app(WorkspaceContext::class)->set(null);

    // Assert a queued resource job cannot run without a workspace
    expect(fn () => CreateNewProject::dispatchSync(
        new NewProject('Unscoped project', 'Description'),
    ))->toThrow(LogicException::class);
});

it('creates factory relationships within the active workspace', function (): void {
    // Arrange factory resources in the second workspace
    app(WorkspaceContext::class)->set('workspace-2');
    $user = User::factory()->create();
    $task = Task::factory()->create();
    $attachment = Attachment::factory()->create();
    $item = ChecklistItem::factory()->create();
    $milestone = Milestone::factory()->create();
    $comment = Comment::factory()->create();
    $project = Project::factory()->create();
    $tag = Tag::factory()->create();

    // Assert each created resource belongs to the active workspace
    expect($user->workspace_id)->toBe('workspace-2');
    foreach ([$task, $attachment, $item, $milestone, $comment, $project, $tag] as $resource) {
        expect($resource->workspace_id)->toBe('workspace-2');
    }

    // Assert related users, tasks and projects belong to the same workspace
    expect(User::find($attachment->uploaded_by)->workspace_id)->toBe('workspace-2');
    expect(Task::find($attachment->attachmentable_id))->not->toBeNull();
    expect(Task::find($item->task_id))->not->toBeNull();
    expect(Project::find($milestone->project_id))->not->toBeNull();
    expect(User::find($comment->user_id)->workspace_id)->toBe('workspace-2');

    // Assert the comment points to a resource in the active workspace
    $target = $comment->commentable_type === 'task'
        ? Task::find($comment->commentable_id)
        : Project::find($comment->commentable_id);
    expect($target)->not->toBeNull();
});

it('includes the current workspace in each factory definition', function (): void {
    // Arrange the second workspace as the current context
    app(WorkspaceContext::class)->set('workspace-2');

    // Assert each factory explicitly supplies the active workspace
    foreach ([User::class, Project::class, Task::class, Milestone::class, ChecklistItem::class, Comment::class, Tag::class, Attachment::class] as $model) {
        expect($model::factory()->definition()['workspace_id'])->toBe('workspace-2');
    }
});
