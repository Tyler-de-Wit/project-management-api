<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attachment>
 */
final class AttachmentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Attachment>
     */
    protected $model = Attachment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Get a random task to assign the attachment to
        $randomTask = Task::raw(function ($collection) {
            return $collection->aggregate([['$sample' => ["size" => 1]]]);
        })->first();

        // Get a random user to assign the attachment to
        $randomUser = User::raw(function ($collection) {
            return $collection->aggregate([['$sample' => ["size" => 1]]]);
        })->first();

        // Generate a random file extension for the attachment
        $randomFileExtension = fake()->fileExtension();

        // Generate a random file name for the attachment
        $randomFileName = fake()->word() . "." . $randomFileExtension;

        return [
            "file_path" => "/attachments" . "/" . $randomFileName,
            "attachmentable_id" => $randomTask->id,
            "attachmentable_type" => "task",
            "uploaded_by" => $randomUser->id,
            "disk" => "s3",
            "original_name" => $randomFileName,
            "mime_type" => "application/" . $randomFileExtension,
            "size" => fake()->numberBetween(100, 999999),
        ];
    }
}
