<?php

declare(strict_types=1);

use App\Jobs\Comments\CreateNewComment;
use App\Jobs\Comments\UpdateComment;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\PolymorphicRelations;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;

beforeEach(function (): void {
    // Arrange a user, task, project and a comment for the tests to use
    $this->user = User::factory()->create();
    $this->task = Task::factory()->create();
    $this->project = Project::factory()->create();
    $this->comment = Comment::factory()->create([
        "user_id" => $this->user->id,
        "commentable_id" => $this->task->id,
        "commentable_type" => PolymorphicRelations::COMMENTABLE_TASK,
        "content" => "Content for original comment",
    ]);

    // Arrange a Personal Access Token for the user
    $token = $this->user->createToken("test-token")->plainTextToken;
    $this->withToken($token);

    // Arrange a non existant ULID for the missing resource tests
    $this->nonExistentUlid = (string) Str::ulid();
});

it(
    "fails a request when data to create a comment fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->postJson("/api/v1/comments", [])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(CreateNewComment::class);
    },
);

it(
    "fails a request when data to update a comment fails validation",
    function (): void {
        Bus::fake();

        // Act and Assert that the HTTP response was 422
        $this->putJson("/api/v1/comments/" . $this->comment->getKey(), [
            "user_id" => 1,
            "commentable_id" => 2,
            "commentable_type" => 3,
            "content" => 4,
        ])->assertUnprocessable();

        // Assert the job was not run
        Bus::assertNotDispatched(UpdateComment::class);
    },
);

it(
    "fails to retrieve an existing comment that doesn't exist",
    function (): void {
        // Act and Assert that the HTTP response was 404
        $this->getJson(
            "/api/v1/comments/" . $this->nonExistentUlid,
        )->assertNotFound();
        $this->putJson(
            "/api/v1/comments/" . $this->nonExistentUlid,
        )->assertNotFound();
        $this->deleteJson(
            "/api/v1/comments/" . $this->nonExistentUlid,
        )->assertNotFound();
    },
);

it(
    "requires a Sanctum-authenticated user to view a comment",
    function (): void {
        // Send request without authorisation header to mimic an unauthenticated user
        $this->withHeaders([
            "Authorization" => "",
        ]);

        // Act and Assert that the HTTP response was 401
        $this->getJson(
            "/api/v1/comments/" . $this->comment->getKey(),
        )->assertUnauthorized();
    },
);
