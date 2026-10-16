<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Comments;

use App\Http\Payloads\Comments\NewComment;
use App\Models\Comment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

final class UpdateCommentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "commentable_type" => [
                "sometimes",
                "required",
                "string",
                Rule::in(["task", "project"]),
            ],
            "commentable_id" => [
                "sometimes",
                "required",
                "ulid",
                function ($attribute, $value, $fail) {
                    $existsInTasks = DB::table("tasks")
                        ->where("id", $value)
                        ->exists();

                    $existsInProjects = DB::table("projects")
                        ->where("id", $value)
                        ->exists();

                    if (!$existsInTasks && !$existsInProjects) {
                        $fail("The selected {$attribute} is invalid.");
                    }
                },
            ],
            "content" => ["sometimes", "required", "string"],
        ];
    }

    public function payload(Comment $comment): NewComment
    {
        $data = $this->validated();

        $id = Auth::id();

        return new NewComment(
            userId: $id,
            commentableId: $data["commentable_id"] ?? $comment->commentable_id,
            commentableType: (string) ($data["commentable_type"] ??
                $comment->commentable_type),
            content: (string) ($data["content"] ?? $comment->content),
        );
    }
}
