<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\PolymorphicRelations;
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
        // Get a random user to assign the comment to
        $randomUser = User::raw(function ($collection) {
            return $collection->aggregate([['$sample' => ['size' => 1]]]);
        })->first();

        // 50 / 50 chance to get a random task or project
        if (mt_rand(0, 1) === 1) {
            $randomCommentable = Task::raw(function ($collection) {
                return $collection->aggregate([['$sample' => ['size' => 1]]]);
            })->first();

            $randomCommentableType = PolymorphicRelations::COMMENTABLE_TASK;
        } else {
            $randomCommentable = Project::raw(function ($collection) {
                return $collection->aggregate([['$sample' => ['size' => 1]]]);
            })->first();

            $randomCommentableType = PolymorphicRelations::COMMENTABLE_PROJECT;
        }

        return [
            'user_id' => $randomUser->id,
            'commentable_id' => $randomCommentable->id,
            'commentable_type' => $randomCommentableType,
            'content' => fake()->paragraph(4),
        ];
    }
}
