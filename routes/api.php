<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(static function (): void {
    Route::middleware('workspace')->as('auth:')
        ->prefix('auth')
        ->group(base_path(path: 'routes/api/auth.php'));

    Route::middleware(['auth:sanctum', 'workspace'])->group(static function (): void {
        Route::prefix('users')->group(base_path(path: 'routes/api/users.php'));
        Route::prefix('projects')->group(base_path(path: 'routes/api/projects.php'));
        Route::prefix('tasks')->group(base_path(path: 'routes/api/tasks.php'));
        Route::prefix('checklist-items')->group(base_path(path: 'routes/api/checklistitems.php'));
        Route::prefix('milestones')->group(base_path(path: 'routes/api/milestones.php'));
        Route::prefix('comments')->group(base_path(path: 'routes/api/comments.php'));
        Route::prefix('tags')->group(base_path(path: 'routes/api/tags.php'));
        Route::prefix('attachments')->group(base_path(path: 'routes/api/attachments.php'));
        Route::prefix('summaries')->group(base_path(path: 'routes/api/summaries.php'));
    });
});

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

Route::post(
    '/webhooks/task-created',
    function (Request $request) {
        Log::info(
            'Task webhook received',
            $request->all(),
        );

        return response()->json([
            'received' => true,
        ]);
    }
);
