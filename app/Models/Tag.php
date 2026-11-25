<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasMongoUlidKey;
use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use MongoDB\Laravel\Eloquent\Model;

final class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
    use BelongsToWorkspace, HasFactory, HasMongoUlidKey;

    protected $connection = 'mongodb';

    protected $table = 'tags';

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'color'];

    /** @var list<string> */
    protected $hidden = ['_id'];

    /**
     * Get the tasks that belong to this tag.
     */
    public function tasks(): BelongsToMany
    {
        return $this->belongsToMany(Task::class);
    }
}
