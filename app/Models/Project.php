<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasMongoUlidKey;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use MongoDB\Laravel\Eloquent\Model;

final class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use BelongsToWorkspace, HasFactory, HasMongoUlidKey;

    protected $connection = 'mongodb';

    protected $table = 'projects';

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'description'];

    /** @var list<string> */
    protected $hidden = ['_id'];

    /**
     * Get the tasks that belong to this project.
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'project_id', '_id');
    }

    /**
     * Get the milestones that belong to this project.
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class);
    }

    /**
     * Get the comments that belong to this project.
     */
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }
}
