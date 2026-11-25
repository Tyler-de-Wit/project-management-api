<?php

namespace Database\Factories;

use App\Models\Project;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
final class ProjectFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Project>
     */
    protected $model = Project::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workspace_id' => app(WorkspaceContext::class)->idOrFail(),
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(3),
        ];
    }
}
