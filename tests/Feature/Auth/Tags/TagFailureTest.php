<?php

declare(strict_types=1);

use App\Jobs\Tags\CreateNewTag;
use App\Jobs\Tags\UpdateTag;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;

beforeEach(function (): void {
    // Arrange a user and a tag for the tests to use
    $this->user = User::factory()->create();
    $this->tag = Tag::factory()->create([
        "name" => "Original Tag",
        "color" => "red",
    ]);

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken("test-token")->plainTextToken;
    $this->withToken($token);

    // Arrange a non existant ULID for the missing resource tests
    $this->nonExistentUlid = (string) Str::ulid();
});

it(
    "fails a request when data to create a tag fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->postJson("/api/v1/tags", [])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(CreateNewTag::class);
    },
);

it(
    "fails a request when data to update a tag fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->putJson("/api/v1/tags/" . $this->tag->getKey(), [
            "name" => 1,
            "color" => 2,
        ])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(UpdateTag::class);
    },
);

it("fails to retrieve an existing tag that doesn't exist", function (): void {
    // Act and Assert that the HTTP response was 404
    $this->getJson("/api/v1/tags/" . $this->nonExistentUlid)->assertNotFound();
    $this->putJson("/api/v1/tags/" . $this->nonExistentUlid)->assertNotFound();
    $this->deleteJson(
        "/api/v1/tags/" . $this->nonExistentUlid,
    )->assertNotFound();
});

it("requires a Sanctum-authenticated user to view a tag", function (): void {
    // Send request without authorisation header to mimic an unauthenticated user
    $this->withHeaders([
        "Authorization" => "",
    ]);

    // Act and Assert that the HTTP response was 401
    $this->getJson(
        "/api/v1/tags/" . $this->tag->getKey(),
    )->assertUnauthorized();
});
