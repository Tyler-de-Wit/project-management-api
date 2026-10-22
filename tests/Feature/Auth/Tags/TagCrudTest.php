<?php

declare(strict_types=1);

use App\Jobs\Tags\CreateNewTag;
use App\Jobs\Tags\DeleteTag;
use App\Jobs\Tags\UpdateTag;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Bus;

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
});

it("accepts a request to create a tag", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->postJson("/api/v1/tags", [
        "name" => "New Tag",
        "color" => "Orange",
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(CreateNewTag::class);
});

it("retrieves an existing tag", function (): void {
    // Act and Assert that the HTTP response was 200
    $this->getJson("/api/v1/tags/" . $this->tag->getKey())->assertOk();

    // Assert that the project exists in the database
    expect(Tag::query()->whereKey($this->tag->getKey())->exists())->toBeTrue();
});

it("accepts a request to update a tag", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->putJson("/api/v1/tags/" . $this->tag->getKey(), [
        "name" => "Updated Tag",
        "color" => "Yellow",
    ])->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(UpdateTag::class);
});

it("accepts a request to delete a tag", function (): void {
    Bus::fake();

    // Act and Assert that the HTTP response was 202
    $this->deleteJson("/api/v1/tags/" . $this->tag->getKey())->assertAccepted();

    // Assert the job was run
    Bus::assertDispatched(DeleteTag::class);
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
