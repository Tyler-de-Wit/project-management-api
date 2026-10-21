<?php

declare(strict_types=1);

use App\Jobs\Projects\CreateNewProject;
use App\Jobs\Projects\DeleteProject;
use App\Jobs\Projects\UpdateProject;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

beforeEach(function (): void {
    // Arrange a user and a project for the tests to use
    $this->user = User::factory()->create();
    $this->project = Project::factory()->create([
        "name" => "Original Project",
        "description" => "Description for the original project",
    ]);

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken("test-token")->plainTextToken;
    $this->withToken($token);
});

it("accepts a request to create a project", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->postJson("/api/v1/projects", [
        "name" => "New Project",
        "description" => "Description for the new project",
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(CreateNewProject::class);
});

it("retrieves an existing project", function (): void {
    // Act and Assert that the HTTP response was 200
    $this->getJson("/api/v1/projects/" . $this->project->getKey())->assertOk();

    // Assert that the project exists in the database
    expect(
        Project::query()->whereKey($this->project->getKey())->exists(),
    )->toBeTrue();
});

it("accepts a request to update a project", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson("/api/v1/projects/" . $this->project->getKey(), [
        "name" => "Updated Project",
        "description" => "Description for the updated project",
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(UpdateProject::class);
});

it("accepts a request to delete a project", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->deleteJson(
        "/api/v1/projects/" . $this->project->getKey(),
    )->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(DeleteProject::class);
});

it(
    "requires a Sanctum-authenticated user to view a project",
    function (): void {
        // Send request without authorisation header to mimic an unauthenticated user
        $this->withHeaders([
            "Authorization" => "",
        ]);

        // Act and Assert that the HTTP response was 401
        $this->getJson(
            "/api/v1/projects/" . $this->project->getKey(),
        )->assertUnauthorized();
    },
);
