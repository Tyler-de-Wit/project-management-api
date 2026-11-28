<?php

declare(strict_types=1);

namespace App\Jobs\Tags;

use App\Models\Tag;
use App\Models\Task;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class DeleteTag implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Tag $tag) {}

    public function handle(): void
    {
        // Find tasks by their stored tag IDs, including older associations
        $tasks = Task::where('tag_ids', $this->tag->getKey())->get();

        foreach ($tasks as $task) {
            // Detach only this tag and retain the task's other tags
            $task->tags()->detach([$this->tag->getKey()]);
        }

        // Delete tag from tags table
        $this->tag->delete();
    }
}
