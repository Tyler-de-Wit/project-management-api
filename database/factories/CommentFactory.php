<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\PolymorphicRelations;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comment>
 */
final class CommentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Comment>
     */
    protected $model = Comment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $workspaceId = app(WorkspaceContext::class)->idOrFail();
        $randomUser = User::query()->where('workspace_id', $workspaceId)->first()
            ?? User::factory()->create();

        if (mt_rand(0, 1) === 1) {
            $randomCommentable = Task::query()->first() ?? Task::factory()->create();
            $randomCommentableType = PolymorphicRelations::COMMENTABLE_TASK;
        } else {
            $randomCommentable = Project::query()->first() ?? Project::factory()->create();
            $randomCommentableType = PolymorphicRelations::COMMENTABLE_PROJECT;
        }

        return [
            'workspace_id' => $workspaceId,
            'user_id' => $randomUser->id,
            'commentable_id' => $randomCommentable->id,
            'commentable_type' => $randomCommentableType,
            'content' => fake()->paragraph(4),
        ];
    }
}
