<?php

namespace Database\Factories;

use App\Models\Milestone;
use App\Models\Project;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Milestone>
 */
final class MilestoneFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Milestone>
     */
    protected $model = Milestone::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $randomProject = Project::query()->first() ?? Project::factory()->create();

        return [
            'workspace_id' => app(WorkspaceContext::class)->idOrFail(),
            'title' => fake()->sentence(6),
            'description' => fake()->paragraph(4),
            'due_date' => fake()
                ->dateTimeBetween('now', '+3 months')
                ->format('Y-m-d'),
            'completed_at' => fake()
                ->optional()
                ->dateTimeBetween('now', '+3 months')
                ?->format('Y-m-d'),
            'project_id' => $randomProject->id,
        ];
    }
}
