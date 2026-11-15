<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Comments;

use App\Http\Payloads\Comments\NewComment;
use App\Models\Comment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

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
        // Models that a comment can belong to
        $allowedAliases = ["task", "project"];

        // Get the type
        $alias = $this->input("commentable_type");

        // Test if the type is a string and matches one of the allowed models
        $modelClass =
            is_string($alias) && in_array($alias, $allowedAliases, true)
                ? Relation::getMorphedModel($alias)
                : null;

        return [
            "commentable_type" => [
                "sometimes",
                "required",
                "string",
                Rule::in($allowedAliases),
            ],
            "commentable_id" => [
                "sometimes",
                "required",
                "ulid",
                Rule::when(
                    $modelClass !== null,
                    fn() => [
                        Rule::exists(
                            $modelClass,
                            new $modelClass()->getKeyName(),
                        ),
                    ],
                ),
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
