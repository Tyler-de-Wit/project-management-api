<?php

declare(strict_types=1);

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use App\Models\Task;
use Database\Factories\ProjectFactory;
use App\Models\Concerns\HasMongoUlidKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory, HasMongoUlidKey;

    protected $connection = "mongodb";

    protected $table = "projects";

    /**
     * @var list<string>
     */
    protected $fillable = ["name", "description"];

    /** @var list<string> */
    protected $hidden = ["_id"];

    /**
     * Get the tasks that belong to this project.
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, "project_id", "_id");
    }

    /**
     * Get the milestones that belong to this project.
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class);
    }
}
