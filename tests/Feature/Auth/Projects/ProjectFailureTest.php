<?php

declare(strict_types=1);

use App\Jobs\Projects\CreateNewProject;
use App\Jobs\Projects\UpdateProject;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;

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

    // Arrange a non existant ULID for the missing resource tests
    $this->nonExistentUlid = (string) Str::ulid();
});

it(
    "fails a request when data to create a project fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->postJson("/api/v1/projects", [])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(CreateNewProject::class);
    },
);

it(
    "fails a request when data to update a project fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->putJson("/api/v1/projects/" . $this->project->getKey(), [
            "name" => 1,
            "description" => 2,
        ])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(UpdateProject::class);
    },
);

it(
    "fails to retrieve an existing project that doesn't exist",
    function (): void {
        // Act and Assert that the HTTP response was 404
        $this->getJson(
            "/api/v1/projects/" . $this->nonExistentUlid,
        )->assertNotFound();
        $this->putJson(
            "/api/v1/projects/" . $this->nonExistentUlid,
        )->assertNotFound();
        $this->deleteJson(
            "/api/v1/projects/" . $this->nonExistentUlid,
        )->assertNotFound();
    },
);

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
