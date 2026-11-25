<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasMongoUlidKey;
use Database\Factories\ChecklistItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

final class ChecklistItem extends Model
{
    /** @use HasFactory<ChecklistItemFactory> */
    use BelongsToWorkspace, HasFactory, HasMongoUlidKey;

    protected $connection = 'mongodb';

    protected $table = 'checklist_items';

    /**
     * @var list<string>
     */
    protected $fillable = ['label', 'completed', 'task_id'];

    /** @var list<string> */
    protected $hidden = ['_id'];

    /**
     * Get the task that this checklist item belongs to.
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id', '_id');
    }
}
