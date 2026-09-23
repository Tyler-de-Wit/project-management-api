<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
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

        return [
            "project_id" => $randomProject->id,
            "assigned_to" => $randomUser->id,
            "name" => fake()->sentence(3),
            "description" => fake()->paragraph(3),
            "status" => fake()->randomElement(["todo", "in_progress", "done"]),
            "due_date" => fake()
                ->optional()
                ->dateTimeBetween("now", "+3 months"),
            "tag_ids" => [],
        ];
    }

    public function done(): static
    {
        return $this->state(fn() => ["status" => "done"]);
    }
}
