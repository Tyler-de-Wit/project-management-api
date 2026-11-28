<?php

declare(strict_types=1);

use App\Jobs\Attachments\SyncTaskAttachments;
use App\Models\Attachment;
use App\Models\Task;
use App\Models\TaskAttachmentSync;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

uses(DatabaseMigrations::class);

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

it("queues a request to sync a task's attachments", function (): void {
    Queue::fake();

    // Act and assert the pending sync is returned
    $id = $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', [
        'attachment_ids' => [$this->attachment1->getKey(), $this->attachment2->getKey()],
    ])->assertAccepted()->assertJsonPath('status', 'pending')->json('id');

    // Assert the queued job references the sync
    Queue::assertPushed(SyncTaskAttachments::class, fn ($job) => $job->sync->getKey() === $id);

    // Assert the sync status can be retrieved
    $this->getJson('/api/v1/tasks/'.$this->task->getKey().'/attachments/'.$id)
        ->assertOk()
        ->assertJsonPath('status', 'pending');
});

it('accepts an empty array when syncing task attachments', function (): void {
    Queue::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', [
        'attachment_ids' => [],
    ])->assertAccepted()->assertJsonPath('attachment_ids', []);

    // Assert the job receives the empty array
    Queue::assertPushed(SyncTaskAttachments::class, fn ($job) => $job->sync->attachment_ids === []);
});

it('rejects invalid attachment ids when syncing task attachments', function (): void {
    Queue::fake();

    // Arrange a deleted attachment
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

    // Assert that the job was not queued
    Queue::assertNotPushed(SyncTaskAttachments::class);
});

it('returns the existing sync for duplicate requests and rejects conflicting requests', function (): void {
    Queue::fake();

    // Arrange the attachment ids to sync
    $url = '/api/v1/tasks/'.$this->task->getKey().'/attachments';
    $ids = [$this->attachment1->getKey(), $this->attachment2->getKey()];

    // Assert the order of attachment ids does not affect duplicate detection
    $id = $this->putJson($url, ['attachment_ids' => $ids])->assertAccepted()->json('id');
    $this->putJson($url, ['attachment_ids' => array_reverse($ids)])
        ->assertAccepted()->assertJsonPath('id', $id);

    // Assert a different request is rejected and only one job was queued
    $this->putJson($url, ['attachment_ids' => []])->assertConflict();
    Queue::assertPushed(SyncTaskAttachments::class, 1);
});

it('replaces task attachments through the queue', function (): void {
    // Arrange a separate queue for this test
    $queue = 'sync-attachments-'.Str::ulid();
    config(['queue.default' => 'database', 'queue.connections.database.queue' => $queue]);

    // Act by requesting an attachment sync
    $id = $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', [
        'attachment_ids' => [$this->attachment2->getKey()],
    ])->assertAccepted()->json('id');

    // Assert the job has not run before the queue worker processes it
    expect($this->attachment1->refresh()->attachmentable_id)->toBe($this->task->getKey())
        ->and($this->attachment2->refresh()->attachmentable_id)->toBe($this->otherTask->getKey());

    // Run the queued job without a workspace in the worker's context
    app(WorkspaceContext::class)->set(null);
    Artisan::call('queue:work', ['connection' => 'database', '--queue' => $queue, '--once' => true]);

    // Assert the worker restored its workspace and synced the attachments
    expect(app(WorkspaceContext::class)->id())->toBeNull();
    app(WorkspaceContext::class)->set('workspace-1');
    expect($this->attachment1->refresh()->attachmentable_id)->toBeNull()
        ->and($this->attachment1->attachmentable_type)->toBeNull()
        ->and($this->attachment2->refresh()->attachmentable_id)->toBe($this->task->getKey())
        ->and($this->attachment2->attachmentable_type)->toBe($this->task->getMorphClass());
    // Assert the sync status is completed
    $this->getJson('/api/v1/tasks/'.$this->task->getKey().'/attachments/'.$id)
        ->assertOk()
        ->assertJsonPath('status', 'completed')
        ->assertJsonPath('active', false);
});

it('clears task attachments when syncing an empty array', function (): void {
    // Arrange a pending sync with no attachments
    $sync = TaskAttachmentSync::create([
        'task_id' => $this->task->getKey(),
        'attachment_ids' => [],
        'detach_ids' => null,
        'completed_operations' => [],
        'failed_operations' => [],
        'status' => 'pending',
        'active' => true,
    ]);

    // Act by syncing the attachments
    new SyncTaskAttachments($sync)->handle();

    // Assert the task's attachment was detached and the sync completed
    expect($this->task->attachments()->count())->toBe(0)
        ->and($this->attachment1->refresh()->attachmentable_id)->toBeNull()
        ->and($this->attachment2->refresh()->attachmentable_id)->toBe($this->otherTask->getKey())
        ->and($sync->refresh()->status)->toBe('completed');
});

it('reports an attachment removed after the request as a partial failure', function (): void {
    // Arrange a pending sync and delete the requested attachment
    $sync = TaskAttachmentSync::create([
        'task_id' => $this->task->getKey(),
        'attachment_ids' => [$this->attachment2->getKey()],
        'detach_ids' => null,
        'completed_operations' => [],
        'failed_operations' => [],
        'status' => 'pending',
        'active' => true,
    ]);
    $this->attachment2->delete();

    // Act by syncing the attachments
    new SyncTaskAttachments($sync)->handle();

    // Assert the missing attachment is reported and the old one was detached
    expect($sync->refresh()->status)->toBe('partially_failed')
        ->and($sync->active)->toBeFalse()
        ->and($sync->failed_operations)->toBe([[
            'attachment_id' => $this->attachment2->getKey(),
            'action' => 'attach',
            'reason' => 'not_found',
        ]])
        ->and($this->attachment1->refresh()->attachmentable_id)->toBeNull();
    // Assert the failure is included in the status response
    $this->getJson('/api/v1/tasks/'.$this->task->getKey().'/attachments/'.$sync->getKey())
        ->assertOk()
        ->assertJsonPath('failed_operations.0.reason', 'not_found');
});

it('retries failed operations without repeating completed operations', function (): void {
    // Arrange a pending sync
    $sync = TaskAttachmentSync::create([
        'task_id' => $this->task->getKey(),
        'attachment_ids' => [$this->attachment2->getKey()],
        'detach_ids' => null,
        'completed_operations' => [],
        'failed_operations' => [],
        'status' => 'pending',
        'active' => true,
    ]);
    $job = new SyncTaskAttachments($sync);
    $attempts = 0;

    // Simulate a temporary failure when attaching the second attachment
    Attachment::saving(function (Attachment $attachment) use (&$attempts): void {
        if ($attachment->is($this->attachment2) && $attempts++ === 0) {
            throw new RuntimeException('Temporary failure');
        }
    });

    // Act by running the job and catching the temporary failure
    try {
        $job->handle();
        $this->fail('Expected the sync to retry.');
    } catch (RuntimeException $exception) {
        expect($exception->getMessage())->toBe('Task attachment sync has operations to retry.');
    }

    // Assert the successful operation was saved and the failed one will retry
    expect($sync->refresh()->status)->toBe('retrying')
        ->and($sync->completed_operations)->toHaveCount(1)
        ->and($sync->failed_operations[0]['reason'])->toBe('update_failed')
        ->and($job->tries)->toBe(3);

    // Act by running the job again
    $job->handle();
    Event::forget('eloquent.saving: '.Attachment::class);

    // Assert the sync completed without repeating the successful operation
    expect($sync->refresh()->status)->toBe('completed')
        ->and($sync->completed_operations)->toHaveCount(2)
        ->and($sync->failed_operations)->toBe([])
        ->and($attempts)->toBe(2);

    // Assert a repeated delivery of the completed job does no further work
    $job->handle();
    expect($sync->refresh()->completed_operations)->toHaveCount(2);
});

it('retries a temporary failure through the queue worker', function (): void {
    // Arrange a separate queue and a temporary attachment update failure
    $queue = 'sync-attachments-'.Str::ulid();
    config(['queue.default' => 'database', 'queue.connections.database.queue' => $queue]);
    Log::spy();
    $attempts = 0;
    Attachment::saving(function (Attachment $attachment) use (&$attempts): void {
        if ($attachment->is($this->attachment2) && $attempts++ === 0) {
            throw new RuntimeException('Temporary failure');
        }
    });

    // Act by requesting an attachment sync
    $id = $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', [
        'attachment_ids' => [$this->attachment2->getKey()],
    ])->assertAccepted()->json('id');

    // Run the first attempt and assert the failure was logged for retry
    Artisan::call('queue:work', ['connection' => 'database', '--queue' => $queue, '--once' => true]);

    expect(TaskAttachmentSync::findOrFail($id)->status)->toBe('retrying');
    Log::shouldHaveReceived('warning')->withArgs(fn ($message) => $message === 'Task attachment sync operation failed.')->once();

    // Advance past the backoff and process the retry
    $this->travel(11)->seconds();
    Artisan::call('queue:work', ['connection' => 'database', '--queue' => $queue, '--once' => true]);
    $this->travelBack();
    Event::forget('eloquent.saving: '.Attachment::class);

    // Assert the retry completed the sync
    expect(TaskAttachmentSync::findOrFail($id)->status)->toBe('completed')
        ->and($this->attachment2->refresh()->attachmentable_id)->toBe($this->task->getKey())
        ->and($attempts)->toBe(2);
});

it('marks exhausted retries as partially failed', function (): void {
    // Arrange a pending sync and a failed attachment update
    $sync = TaskAttachmentSync::create([
        'task_id' => $this->task->getKey(),
        'attachment_ids' => [$this->attachment2->getKey()],
        'detach_ids' => null,
        'completed_operations' => [],
        'failed_operations' => [],
        'status' => 'pending',
        'active' => true,
    ]);
    Attachment::saving(function (Attachment $attachment): void {
        if ($attachment->is($this->attachment2)) {
            throw new RuntimeException('Update failed');
        }
    });
    $job = new SyncTaskAttachments($sync);

    // Run the job and simulate the queue calling its failure handler
    try {
        $job->handle();
        $this->fail('Expected the sync to fail.');
    } catch (RuntimeException $exception) {
        $job->failed($exception);
    }
    Event::forget('eloquent.saving: '.Attachment::class);

    // Assert the sync records the partial failure
    expect($sync->refresh()->status)->toBe('partially_failed')
        ->and($sync->active)->toBeFalse()
        ->and($sync->failed_operations[0]['reason'])->toBe('update_failed');
});

it('reports partial failure when the queue exhausts its retries', function (): void {
    // Arrange a separate queue and a failed attachment update
    $queue = 'sync-attachments-'.Str::ulid();
    config(['queue.default' => 'database', 'queue.connections.database.queue' => $queue]);
    Attachment::saving(function (Attachment $attachment): void {
        if ($attachment->is($this->attachment2)) {
            throw new RuntimeException('Update failed');
        }
    });

    // Act by requesting a sync with the existing and new attachments
    $id = $this->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', [
        'attachment_ids' => [$this->attachment1->getKey(), $this->attachment2->getKey()],
    ])->assertAccepted()->json('id');

    // Process all three attempts after their backoff periods
    Artisan::call('queue:work', ['connection' => 'database', '--queue' => $queue, '--once' => true]);
    $this->travel(11)->seconds();
    Artisan::call('queue:work', ['connection' => 'database', '--queue' => $queue, '--once' => true]);
    $this->travel(31)->seconds();
    Artisan::call('queue:work', ['connection' => 'database', '--queue' => $queue, '--once' => true]);
    $this->travelBack();
    Event::forget('eloquent.saving: '.Attachment::class);

    // Assert the sync records the failure after all retries
    $sync = TaskAttachmentSync::findOrFail($id);
    expect($sync->status)->toBe('partially_failed')
        ->and($sync->active)->toBeFalse()
        ->and($sync->error)->toBe('processing_failed')
        ->and($sync->failed_operations[0]['reason'])->toBe('update_failed');
});

it('only shows a sync for the correct task and workspace', function (): void {
    // Arrange a sync for the task
    $sync = TaskAttachmentSync::create([
        'task_id' => $this->task->getKey(),
        'attachment_ids' => [],
        'detach_ids' => null,
        'completed_operations' => [],
        'failed_operations' => [],
        'status' => 'pending',
        'active' => true,
    ]);

    // Assert the sync cannot be retrieved through a different task
    $this->getJson('/api/v1/tasks/'.$this->otherTask->getKey().'/attachments/'.$sync->getKey())->assertNotFound();

    // Arrange a sync in another workspace
    Workspace::query()->create(['_id' => 'workspace-2', 'name' => 'Other workspace']);
    app(WorkspaceContext::class)->set('workspace-2');
    $foreignTask = Task::factory()->create();
    $foreignSync = TaskAttachmentSync::create([
        'task_id' => $foreignTask->getKey(),
        'attachment_ids' => [],
        'detach_ids' => null,
        'completed_operations' => [],
        'failed_operations' => [],
        'status' => 'pending',
        'active' => true,
    ]);
    app(WorkspaceContext::class)->set('workspace-1');

    // Assert the other workspace's sync cannot be retrieved
    $this->getJson('/api/v1/tasks/'.$this->task->getKey().'/attachments/'.$foreignSync->getKey())->assertNotFound();
});

it('requires an existing task when syncing attachments', function (): void {
    // Act and Assert that the HTTP response was 404
    $this->putJson('/api/v1/tasks/'.Str::ulid().'/attachments', ['attachment_ids' => []])->assertNotFound();
});

it('requires an authenticated user when syncing attachments', function (): void {
    // Act and Assert that the HTTP response was 401
    $this->withoutToken()->putJson('/api/v1/tasks/'.$this->task->getKey().'/attachments', [
        'attachment_ids' => [],
    ])->assertUnauthorized();
});
