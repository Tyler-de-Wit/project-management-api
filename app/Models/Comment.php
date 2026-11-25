<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasMongoUlidKey;
use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use MongoDB\Laravel\Eloquent\Model;

final class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use BelongsToWorkspace, HasFactory, HasMongoUlidKey;

    protected $connection = 'mongodb';

    protected $table = 'comments';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'commentable_id',
        'commentable_type',
        'content',
    ];

    /** @var list<string> */
    protected $hidden = ['_id'];

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Get the user that this comment is assigned to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
