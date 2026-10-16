<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Comments;

use App\Http\Payloads\Comments\NewComment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

final class StoreCommentRequest extends FormRequest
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
                "required",
                "string",
                Rule::in(["task", "project"]),
            ],
            "commentable_id" => [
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
            "content" => ["required", "string"],
        ];
    }

    public function payload(): NewComment
    {
        $data = $this->validated();

        $id = Auth::id();

        return new NewComment(
            userId: $id,
            commentableId: $data["commentable_id"],
            commentableType: (string) $data["commentable_type"],
            content: (string) $data["content"],
        );
    }
}
