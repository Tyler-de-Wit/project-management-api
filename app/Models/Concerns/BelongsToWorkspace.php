<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

trait BelongsToWorkspace
{
    protected static function bootBelongsToWorkspace(): void
    {
        /**
         * Add a global scope to filter models by the current workspace.
         */
        static::addGlobalScope('workspace', static function (Builder $query): void {
            $query->where('workspace_id', app(WorkspaceContext::class)->idOrFail());
        });

        /**
         * Set the workspace_id attribute when creating a new model.
         */
        static::creating(static function (Model $model): void {
            $model->workspace_id = app(WorkspaceContext::class)->idOrFail();
        });

        /**
         * Prevent changing the workspace_id attribute when updating a model.
         */
        static::updating(static function (Model $model): void {
            if ($model->isDirty('workspace_id') || $model->workspace_id !== app(WorkspaceContext::class)->idOrFail()) {
                throw new LogicException('Workspace membership cannot be changed.');
            }
        });
    }
}
