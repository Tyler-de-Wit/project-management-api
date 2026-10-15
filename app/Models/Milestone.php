<?php

declare(strict_types=1);

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;
use Database\Factories\MilestoneFactory;
use App\Models\Concerns\HasMongoUlidKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;

final class Milestone extends Model
{
    /** @use HasFactory<MilestoneFactory> */
    use HasFactory, HasMongoUlidKey;

    protected $connection = "mongodb";

    protected $table = "milestones";

    /**
     * @var list<string>
     */
    protected $fillable = [
        "title",
        "description",
        "due_date",
        "completed_at",
        "project_id",
    ];

    /** @var list<string> */
    protected $hidden = ["_id"];

    /**
     * Get the project that this milestone is assigned to.
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
