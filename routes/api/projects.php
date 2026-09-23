<?php

declare(strict_types=1);

use App\Http\Api\Controllers\Projects\DeleteController;
use App\Http\Api\Controllers\Projects\ShowController;
use App\Http\Api\Controllers\Projects\StoreController;
use App\Http\Api\Controllers\Projects\UpdateController;
use App\Http\Api\Resources\ProjectResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\Project;
use App\Support\Pagination;
use Illuminate\Support\Facades\Route;

// Get all projects
Route::get("/", function () {
    $projects = Pagination::simple(Project::query());

    return new PaginatedCollectionResponse(
        data: ProjectResource::collection($projects),
    );
})->name("index");

// Create a new project
Route::post("/", StoreController::class)->name("store");

// Edit a project
Route::put("/{project}", UpdateController::class)
    ->whereUlid("project")
    ->name("update");

// Get a single project
Route::get("/{project}", ShowController::class)
    ->whereUlid("project")
    ->name("show");

// Delete a project
Route::delete("/{project}", DeleteController::class)
    ->whereUlid("project")
    ->name("delete");
