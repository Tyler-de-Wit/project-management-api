<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
final class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        // Get a random user to assign the task to
        $randomUser = User::raw(function ($collection) {
            return $collection->aggregate([['$sample' => ["size" => 1]]]);
        })->first();

        // Get a random project to assign the task to
        $randomProject = Project::raw(function ($collection) {
            return $collection->aggregate([['$sample' => ["size" => 1]]]);
        })->first();

        // Array of tags id's that is going to be assigned to each task
        $tagIds = [];

        // Generate a random amount of tags (between 0 and 3) to be assigned to a task
        $tagsAmount = mt_rand(0, 3);

        for ($i = 0; $i < $tagsAmount; $i++) {
            // Get a random tag to assign to the task
            $randomTag = Tag::raw(function ($collection) {
                return $collection->aggregate([['$sample' => ["size" => 1]]]);
            })->first();

            // Append the random tag's id onto the array
            $tagIds[] = $randomTag->id;
        }

        return [
            "project_id" => $randomProject->id,
            "assigned_to" => $randomUser->id,
            "name" => fake()->sentence(3),
            "description" => fake()->paragraph(3),
            "status" => fake()->randomElement(["todo", "in_progress", "done"]),
            "due_date" => fake()
                ->optional()
                ->dateTimeBetween("now", "+3 months"),
            "tag_ids" => $tagIds,
        ];
    }

    public function done(): static
    {
        return $this->state(fn() => ["status" => "done"]);
    }
}
