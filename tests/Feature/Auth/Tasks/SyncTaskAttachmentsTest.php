<?php

declare(strict_types=1);

use App\Http\Payloads\Attachments\SyncAttachments;
use App\Jobs\Attachments\SyncTaskAttachments;
use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function (): void {
    // Arrange a user, task and attachments for the test to use
    $this->user = User::factory()->create();
    $this->task = Task::factory()->create();
    $this->otherTask = Task::factory()->create();
    $this->attachment1 = Attachment::factory()->create(['attachmentable_id' => $this->task->getKey()]);
    $this->attachment2 = Attachment::factory()->create(['attachmentable_id' => $this->otherTask->getKey()]);

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken('test-token')->plainTextToken;
    $this->withToken($token);
});

it("accepts a request to sync a task's attachments", function (): void {
    Queue::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', [
        'attachment_ids' => [$this->attachment1->getKey(), $this->attachment2->getKey()],
    ])->assertAccepted();

    // Assert that the job receives the requested attachments
    Queue::assertPushed(SyncTaskAttachments::class, fn ($job) => $job->task->is($this->task) && $job->payload->attachmentIds === [
        $this->attachment1->getKey(), $this->attachment2->getKey(),
    ]
    );
});

it('accepts an empty array when syncing task attachments', function (): void {
    Queue::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', [
        'attachment_ids' => [],
    ])->assertAccepted();

    // Assert that the job receives the empty array
    Queue::assertPushed(SyncTaskAttachments::class, fn ($job) => $job->payload->attachmentIds === []);
});

it('rejects invalid attachment ids when syncing task attachments', function (): void {
    Bus::fake();
    $this->attachment2->delete();

    // Assert missing, invalid, duplicate and deleted attachment ids are rejected
    foreach ([
        [],
        ['attachment_ids' => null],
        ['attachment_ids' => [(string) Str::ulid()]],
        ['attachment_ids' => [$this->attachment1->getKey(), $this->attachment1->getKey()]],
        ['attachment_ids' => [$this->attachment2->getKey()]],
    ] as $data) {
        $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', $data)->assertUnprocessable();
    }

    // Assert that the job was not run
    Bus::assertNotDispatched(SyncTaskAttachments::class);
});

it('replaces task attachments when syncing', function (): void {
    // Arrange an attachment that should remain on the other task
    $otherAttachment = Attachment::factory()->create(['attachmentable_id' => $this->otherTask->getKey()]);

    // Act by replacing the task's attachment
    (new SyncTaskAttachments($this->task, new SyncAttachments([$this->attachment2->getKey()])))->handle();

    // Assert that the old attachment was detached and the new one was attached
    expect($this->attachment1->refresh()->attachmentable_id)->toBeNull()
        ->and($this->attachment1->attachmentable_type)->toBeNull()
        ->and($this->attachment2->refresh()->attachmentable_id)->toBe($this->task->getKey())
        ->and($this->attachment2->attachmentable_type)->toBe($this->task->getMorphClass())
        ->and($otherAttachment->refresh()->attachmentable_id)->toBe($this->otherTask->getKey());
});

it('syncs task attachments through the queue', function (): void {
    // Arrange a separate queue for this test
    $queue = 'sync-attachments-'.Str::ulid();
    config(['queue.default' => 'database', 'queue.connections.database.queue' => $queue]);

    // Act by sending a request to replace the task's attachment
    $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', [
        'attachment_ids' => [$this->attachment2->getKey()],
    ])->assertAccepted();

    // Assert the job has not run before the queue worker processes it
    expect($this->attachment1->refresh()->attachmentable_id)->toBe($this->task->getKey())
        ->and($this->attachment2->refresh()->attachmentable_id)->toBe($this->otherTask->getKey());

    // Run the queued job without a workspace in the worker's context
    app(WorkspaceContext::class)->set(null);
    Artisan::call('queue:work', ['connection' => 'database', '--queue' => $queue, '--once' => true, '--tries' => 1]);

    // Assert the worker restored its context and the job updated the attachments
    expect(app(WorkspaceContext::class)->id())->toBeNull();
    app(WorkspaceContext::class)->set('workspace-1');
    expect($this->attachment1->refresh()->attachmentable_id)->toBeNull()
        ->and($this->attachment2->refresh()->attachmentable_id)->toBe($this->task->getKey());
});

it('clears task attachments when syncing an empty array', function (): void {
    // Act by syncing an empty array
    (new SyncTaskAttachments($this->task, new SyncAttachments([])))->handle();

    // Assert that the attachment was detached without being deleted
    expect($this->task->attachments()->count())->toBe(0)
        ->and($this->attachment1->refresh()->attachmentable_id)->toBeNull()
        ->and($this->attachment1->attachmentable_type)->toBeNull()
        ->and($this->attachment2->refresh()->attachmentable_id)->toBe($this->otherTask->getKey());
});

it('requires an existing task when syncing attachments', function (): void {
    // Assert that a missing task is rejected
    $this->putJson('/api/v1/tasks/'.Str::ulid().'/attachments', ['attachment_ids' => []])->assertNotFound();
});

it('requires an authenticated user when syncing attachments', function (): void {
    // Assert that an unauthenticated request is rejected
    $this->withoutToken()->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', [
        'attachment_ids' => [],
    ])->assertUnauthorized();
});
