<?php

namespace Database\Factories;

use App\Models\Tag;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tag>
 */
final class TagFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Tag>
     */
    protected $model = Tag::class;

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
            'color' => fake()->randomElement([
                'red',
                'orange',
                'yellow',
                'green',
                'blue',
                'purple',
                'pink',
                'gray',
                'black',
                'white',
            ]),
        ];
    }
}
