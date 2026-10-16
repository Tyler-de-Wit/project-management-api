<?php

declare(strict_types=1);

namespace App\Jobs\Comments;

use App\Models\Comment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class DeleteComment implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Comment $comment) {}

    public function handle(): void
    {
        // Delete comment from comments table
        $this->comment->delete();
    }
}
