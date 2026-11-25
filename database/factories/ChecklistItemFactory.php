<?php

namespace Database\Factories;

use App\Models\ChecklistItem;
use App\Models\Task;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistItem>
 */
final class ChecklistItemFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<ChecklistItem>
     */
    protected $model = ChecklistItem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $randomTask = Task::query()->first() ?? Task::factory()->create();

        return [
            'workspace_id' => app(WorkspaceContext::class)->idOrFail(),
            'label' => fake()->sentence(6),
            'completed' => (int) fake()->boolean(50),
            'task_id' => $randomTask->id,
        ];
    }
}
