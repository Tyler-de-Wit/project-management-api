<?php

declare(strict_types=1);

use App\Jobs\Tasks\CreateNewTask;
use App\Jobs\Tasks\DeleteTask;
use App\Jobs\Tasks\UpdateTask;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

beforeEach(function (): void {
    // Arrange a user, project and a task for the tests to use
    $this->user = User::factory()->create();
    $this->project = Project::factory()->create();
    $this->task = Task::factory()->create([
        "user_id" => $this->user->id,
        "project_id" => $this->project->id,
        "name" => "Original task",
        "status" => "todo",
    ]);

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken("test-token")->plainTextToken;
    $this->withToken($token);
});

it("accepts a request to create a task", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->postJson("/api/v1/tasks", [
        "name" => "New task",
        "description" => "",
        "status" => "todo",
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(CreateNewTask::class);
});

it("retrieves a list of tasks", function (): void {
    // Arrange multiple tasks for the test to use
    Task::factory()->count(2)->create();

    // Act and Assert that the HTTP response was 200
    $response = $this->getJson("/api/v1/tasks")->assertOk();

    // Assert that the response has more than 1 resource
    $this->assertGreaterThan(1, count($response->json()));
});

it("retrieves an existing task", function (): void {
    // Act and Assert that the HTTP response was 200
    $this->getJson("/api/v1/tasks/" . $this->task->getKey())->assertOk();

    // Assert that the task exists in the database
    expect(
        Task::query()->whereKey($this->task->getKey())->exists(),
    )->toBeTrue();
});

it("accepts a request to update a task", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson("/api/v1/tasks/" . $this->task->getKey(), [
        "name" => "Updated task",
        "status" => "in_progress",
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(UpdateTask::class);
});

it("accepts a request to delete a task", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->deleteJson(
        "/api/v1/tasks/" . $this->task->getKey(),
    )->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(DeleteTask::class);
});
