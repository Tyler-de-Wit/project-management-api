<?php

declare(strict_types=1);

use App\Http\Payloads\Tags\SyncTags;
use App\Http\Payloads\Tasks\NewTask;
use App\Jobs\Tags\DeleteTag;
use App\Jobs\Tags\SyncTaskTags;
use App\Jobs\Tasks\CreateNewTask;
use App\Jobs\Tasks\UpdateTask;
use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

beforeEach(function (): void {
    // Arrange a user, project, task and tags for the test to use
    $this->user = User::factory()->create();
    $this->project = Project::factory()->create();
    $this->task = Task::factory()->create([
        "user_id" => $this->user->id,
        "project_id" => $this->project->id,
        "name" => "Original task",
        "status" => "todo",
    ]);
    $this->tag1 = Tag::factory()->create();
    $this->tag2 = Tag::factory()->create();

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken("test-token")->plainTextToken;
    $this->withToken($token);
});

it("accepts a request to sync a task's tags", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson("/api/v1/tasks/" . $this->task->getKey() . "/tags", [
        "tag_ids" => [$this->tag1->getKey(), $this->tag2->getKey()],
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(SyncTaskTags::class);
});

it('accepts an empty array when syncing task tags', function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/tags', [
        'tag_ids' => [],
    ])->assertAccepted();

    // Assert that the job receives the empty array
    Bus::assertDispatched(SyncTaskTags::class, fn ($job) => $job->payload->tagIds === []);
});

it('requires the tag ids field when syncing task tags', function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 422
    $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/tags', [])->assertUnprocessable();

    // Assert that the job was not run
    Bus::assertNotDispatched(SyncTaskTags::class);
});

it('rejects null tag ids when updating a task', function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 422
    $this->putJson('/api/v1/tasks/'.$this->task->getKey(), [
        'tag_ids' => null,
    ])->assertUnprocessable();

    // Assert that the job was not run
    Bus::assertNotDispatched(UpdateTask::class);
});

it('adds task references to tags when creating a task', function (): void {
    // Arrange a new task with a tag
    $payload = new NewTask('New Task', null, 'todo', null, null, [$this->tag1->getKey()]);

    // Act by creating the task
    $task = (new CreateNewTask($payload))->handle();

    // Assert that both sides of the relationship were saved
    expect($task->refresh()->tag_ids)->toContain($this->tag1->getKey())
        ->and($this->tag1->refresh()->task_ids)->toContain($task->getKey());
});

it('replaces task tags on both sides when updating a task', function (): void {
    // Arrange a task with an existing tag and a replacement tag
    $this->task->tags()->sync([$this->tag1->getKey()]);
    $payload = new NewTask('Updated Task', null, 'todo', null, null, [$this->tag2->getKey()]);

    // Act by updating the task's tags
    (new UpdateTask($this->task, $payload, true))->handle();

    // Assert that the old tag was detached and the new tag was attached
    expect($this->task->refresh()->tag_ids)->toBe([$this->tag2->getKey()])
        ->and($this->tag1->refresh()->task_ids ?? [])->not->toContain($this->task->getKey())
        ->and($this->tag2->refresh()->task_ids)->toContain($this->task->getKey());
});

it('preserves task tags when updating without tag ids', function (): void {
    // Arrange a task with an existing tag
    $this->task->tags()->sync([$this->tag1->getKey()]);
    $payload = new NewTask('Updated Task', null, 'todo', null, null, []);

    // Act by updating the task without syncing its tags
    (new UpdateTask($this->task, $payload))->handle();

    // Assert that the existing tag is still attached
    expect($this->task->refresh()->tag_ids)->toBe([$this->tag1->getKey()])
        ->and($this->tag1->refresh()->task_ids)->toContain($this->task->getKey());
});

it('clears task tags when updating with an empty array', function (): void {
    // Arrange a task with an existing tag
    $this->task->tags()->sync([$this->tag1->getKey()]);
    $payload = new NewTask('Updated Task', null, 'todo', null, null, []);

    // Act by updating the task with no tags
    (new UpdateTask($this->task, $payload, true))->handle();

    // Assert that both sides of the relationship were cleared
    expect($this->task->refresh()->tag_ids ?? [])->toBe([])
        ->and($this->tag1->refresh()->task_ids ?? [])->not->toContain($this->task->getKey());
});

it('clears task tags when syncing an empty array', function (): void {
    // Arrange a task with an existing tag
    $this->task->tags()->sync([$this->tag1->getKey()]);

    // Act by syncing an empty array
    (new SyncTaskTags($this->task, new SyncTags([])))->handle();

    // Assert that both sides of the relationship were cleared
    expect($this->task->refresh()->tag_ids ?? [])->toBe([])
        ->and($this->tag1->refresh()->task_ids ?? [])->not->toContain($this->task->getKey());
});

it('removes a deleted tag from every task while retaining other tags', function (): void {
    // Arrange two tasks sharing a tag, with another tag on the first task
    $secondTask = Task::factory()->create();
    $this->task->tags()->sync([$this->tag1->getKey(), $this->tag2->getKey()]);
    $secondTask->tags()->sync([$this->tag1->getKey()]);

    // Act by deleting the shared tag
    (new DeleteTag($this->tag1))->handle();

    // Assert that the shared tag was removed and the other tag remains
    expect($this->task->refresh()->tag_ids)->toBe([$this->tag2->getKey()])
        ->and($secondTask->refresh()->tag_ids ?? [])->toBe([])
        ->and($this->tag2->refresh()->task_ids)->toContain($this->task->getKey())
        ->and(Tag::find($this->tag1->getKey()))->toBeNull();
});
