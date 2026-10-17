<?php

declare(strict_types=1);

use App\Http\Api\Controllers\Tags\SyncController;
use App\Http\Api\Controllers\Tasks\DeleteController;
use App\Http\Api\Controllers\Tasks\ShowController;
use App\Http\Api\Controllers\Tasks\StoreController;
use App\Http\Api\Controllers\Tasks\UpdateController;
use App\Http\Api\Resources\TaskResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\Project;
use App\Models\Task;
use App\Support\Pagination;
use Illuminate\Support\Facades\Route;

// Get all tasks
Route::get("/", function () {
    $tasks = Pagination::simple(
        Task::query()->with(["user", "project", "tags"]),
    );

    return new PaginatedCollectionResponse(
        data: TaskResource::collection($tasks),
    );
})->name("index");

// Create a new task
Route::post("/", StoreController::class)->name("store");

// Edit a task
Route::put("/{task}", UpdateController::class)
    ->whereUlid("task")
    ->name("update");

// Get a single task
Route::get("/{task}", ShowController::class)->whereUlid("task")->name("show");

// Delete a task
Route::delete("/{task}", DeleteController::class)
    ->whereUlid("task")
    ->name("delete");

// Get all of a project's tasks
Route::get("/projects/{project}", function (Project $project) {
    $query = $project
        ->tasks()
        ->with(["user", "project", "tags"])
        ->getQuery();

    $tasks = Pagination::simple($query);

    return new PaginatedCollectionResponse(
        data: TaskResource::collection($tasks),
    );
})
    ->whereUlid("project")
    ->name("projectTasks");

// Sync a task's tags
Route::put("/{task}/tags", SyncController::class)
    ->whereUlid("task")
    ->name("tasks.sync");
