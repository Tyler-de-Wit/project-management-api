<?php

declare(strict_types=1);

namespace App\Jobs\Comments;

use App\Http\Payloads\Comments\NewComment;
use App\Models\Comment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class UpdateComment implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Comment $comment,
        public readonly NewComment $payload,
    ) {}

    public function handle(): Comment
    {
        $this->comment->update($this->payload->toArray());

        return $this->comment->refresh();
    }
}
