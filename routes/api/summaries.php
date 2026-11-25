<?php

declare(strict_types=1);

use App\Http\Api\Controllers\Summaries\CreateTaskSummaryController;
use App\Http\Api\Controllers\Summaries\DownloadTaskSummaryController;
use App\Http\Api\Controllers\Summaries\TaskSummaryStatusController;
use Illuminate\Support\Facades\Route;

// Request a new task summary
Route::post('tasks/{task}', CreateTaskSummaryController::class)
    ->whereUlid('task');

// Query the status of a task summary
Route::get('tasks/{summary}', TaskSummaryStatusController::class)
    ->whereUlid('summary')
    ->middleware('throttle:'.config('pdfco.status_rate_limit', 60).',1');

// Download a completed task summary
Route::get('tasks/{summary}/download', DownloadTaskSummaryController::class)
    ->whereUlid('summary');
