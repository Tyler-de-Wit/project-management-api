<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToWorkspace;
use App\Models\Concerns\HasMongoUlidKey;
use MongoDB\Laravel\Eloquent\Model;

final class TaskAttachmentSync extends Model
{
    use BelongsToWorkspace, HasMongoUlidKey;

    protected $connection = 'mongodb';

    protected $table = 'task_attachment_syncs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'task_id',
        'attachment_ids',
        'detach_ids',
        'completed_operations',
        'failed_operations',
        'error',
        'status',
        'active',
    ];
}
