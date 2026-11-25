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
        // Find tasks containing this tag's id
        $tasks = Task::where('tag_ids', $this->tag->id)->get();

        foreach ($tasks as $task) {
            // Get the tag ids
            $tagIds = $task->tag_ids ?? [];

            // Remove this tag's id
            $tagIds = array_values(array_diff($tagIds, [$this->tag->id]));

            // Update the tag_ids in the tasks table
            $task->update([
                'tag_ids' => $tagIds,
            ]);
        }

        // Delete tag from tags table
        $this->tag->delete();
    }
}
