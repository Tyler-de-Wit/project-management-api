<?php

declare(strict_types=1);

use App\Jobs\Tags\SyncTaskTags;
use App\Jobs\Tasks\CreateNewTask;
use App\Jobs\Tasks\UpdateTask;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;

beforeEach(function (): void {
    // Arrange a user, project and a task for the tests to use
    $this->user = User::factory()->create();
    $this->project = Project::factory()->create();
    $this->task = Task::factory()->create([
        "project_id" => $this->project->id,
        "assigned_to" => $this->user->id,
        "name" => "Original Task",
        "description" => "Original Task Description",
        "status" => "todo",
        "due_date" => "2026-12-12",
    ]);

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken("test-token")->plainTextToken;
    $this->withToken($token);

    // Arrange a non existant ULID for the missing resource tests
    $this->nonExistentUlid = (string) Str::ulid();
});

it(
    "fails a request when data to create a task fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->postJson("/api/v1/tasks", [])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(CreateNewTask::class);
    },
);

it(
    "fails a request when data to update a task fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->putJson("/api/v1/tasks/" . $this->task->getKey(), [
            "project_id" => 1,
            "assigned_to" => 2,
            "name" => 3,
            "description" => 4,
            "status" => 5,
            "due_date" => 6,
        ])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(UpdateTask::class);
    },
);

it(
    "fails a request when data to sync a task's tags fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->putJson(
            "/api/v1/tasks/" . $this->task->getKey() . "/tags",
            [],
        )->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(SyncTaskTags::class);
    },
);

it("fails to retrieve an existing task that doesn't exist", function (): void {
    // Act and Assert that the HTTP response was 404
    $this->getJson("/api/v1/tasks/" . $this->nonExistentUlid)->assertNotFound();
    $this->putJson("/api/v1/tasks/" . $this->nonExistentUlid)->assertNotFound();
    $this->deleteJson(
        "/api/v1/tasks/" . $this->nonExistentUlid,
    )->assertNotFound();
});

it("requires a Sanctum-authenticated user to view a task", function (): void {
    // Send request without authorisation header to mimic an unauthenticated user
    $this->withHeaders([
        "Authorization" => "",
    ]);

    // Act and Assert that the HTTP response was 401
    $this->getJson(
        "/api/v1/tasks/" . $this->task->getKey(),
    )->assertUnauthorized();
});
