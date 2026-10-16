<?php

declare(strict_types=1);

namespace App\Jobs\Comments;

use App\Http\Payloads\Comments\NewComment;
use App\Models\Comment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class CreateNewComment implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly NewComment $payload) {}

    public function handle(): void
    {
        Comment::query()->create($this->payload->toArray());
    }
}
