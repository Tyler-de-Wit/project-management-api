<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasMongoUlidKey;
use Database\Factories\MilestoneFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Eloquent\Model;

final class Milestone extends Model
{
    /** @use HasFactory<MilestoneFactory> */
    use BelongsToWorkspace, HasFactory, HasMongoUlidKey;

    protected $connection = 'mongodb';

    protected $table = 'milestones';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'due_date',
        'completed_at',
        'project_id',
    ];

    /** @var list<string> */
    protected $hidden = ['_id'];

    /**
     * Get the project that this milestone is assigned to.
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
