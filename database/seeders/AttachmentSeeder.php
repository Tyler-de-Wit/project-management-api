<?php

namespace Database\Seeders;

use App\Models\Attachment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class AttachmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get a random task to assign the attachment to
        $randomTask = Task::raw(function ($collection) {
            return $collection->aggregate([['$sample' => ["size" => 1]]]);
        })->first();

        // Get a random user to assign the attachment to
        $randomUser = User::raw(function ($collection) {
            return $collection->aggregate([['$sample' => ["size" => 1]]]);
        })->first();

        $seedAttachments = [
            [
                "file_path" => "/attachments/task-list.pdf",
                "attachmentable_id" => $randomTask->id,
                "attachmentable_type" => "task",
                "uploaded_by" => $randomUser->id,
                "disk" => "s3",
                "original_name" => "task-list.pdf",
                "mime_type" => "application/pdf",
                "size" => 120253,
            ],
            [
                "file_path" => "/attachments/task-requirements.pdf",
                "attachmentable_id" => $randomTask->id,
                "attachmentable_type" => "task",
                "uploaded_by" => $randomUser->id,
                "disk" => "s3",
                "original_name" => "task-requirements.pdf",
                "mime_type" => "application/pdf",
                "size" => 145128,
            ],
        ];

        // Create all the seedAttachments in the database
        foreach ($seedAttachments as $newAttachment) {
            Attachment::UpdateOrCreate(
                ["file_path" => $newAttachment["file_path"]],
                [$newAttachment],
            );
        }
    }
}
