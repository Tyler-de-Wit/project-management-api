<?php

declare(strict_types=1);

use App\Http\Api\Controllers\Attachments\SyncController as SyncAttachmentsController;
use App\Http\Api\Controllers\Attachments\SyncStatusController as SyncAttachmentsStatusController;
use App\Http\Api\Controllers\Tags\SyncController as SyncTagsController;
use App\Http\Api\Controllers\Tasks\DeleteController;
use App\Http\Api\Controllers\Tasks\ShowController;
use App\Http\Api\Controllers\Tasks\StoreController;
use App\Http\Api\Controllers\Tasks\UpdateController;
use App\Http\Api\Resources\TaskResource;
use App\Http\Api\Responses\PaginatedCollectionResponse;
use App\Models\Project;
use App\Models\Task;
use App\Support\Pagination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Get all tasks
Route::get('/', function (Request $request) {
    $query = Task::query()->with(['user', 'project', 'tags']);

    // If status is provided in the query string
    // filter the query based on the task's status
    if ($request->filled('status')) {
        $query->where('status', $request->string('status')->toString());
    }

    $tasks = Pagination::simple($query);

    return new PaginatedCollectionResponse(
        data: TaskResource::collection($tasks),
    );
})->name('index');

// Create a new task
Route::post('/', StoreController::class)->name('store');

// Edit a task
Route::put('/{task}', UpdateController::class)
    ->whereUlid('task')
    ->name('update');

// Get a single task
Route::get('/{task}', ShowController::class)->whereUlid('task')->name('show');

// Delete a task
Route::delete('/{task}', DeleteController::class)
    ->whereUlid('task')
    ->name('delete');

// Get all of a project's tasks
Route::get('/projects/{project}', function (Project $project) {
    $query = $project
        ->tasks()
        ->with(['user', 'project', 'tags'])
        ->getQuery();

    $tasks = Pagination::simple($query);

    return new PaginatedCollectionResponse(
        data: TaskResource::collection($tasks),
    );
})
    ->whereUlid('project')
    ->name('projectTasks');

// Sync a task's tags
Route::put('/{task}/tags', SyncTagsController::class)
    ->whereUlid('task')
    ->name('tasks.sync');

// Sync a task's attachments
Route::put('/{task}/attachments', SyncAttachmentsController::class)
    ->whereUlid('task')
    ->name('tasks.attachments.sync');

// Get the status of an attachment sync
Route::get('/{task}/attachments/{sync}', SyncAttachmentsStatusController::class)
    ->whereUlid(['task', 'sync'])
    ->name('tasks.attachments.sync.status');
