<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Comments;

use App\Http\Payloads\Comments\NewComment;
use App\Models\Comment;
use App\Support\PolymorphicRelations;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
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
        // Get the type
        $alias = $this->input('commentable_type');

        // Test if the type is a string and set the model based on that type
        $modelClass = is_string($alias)
            ? PolymorphicRelations::classForCommentableAlias($alias)
            : null;

        return [
            'commentable_type' => [
                'required_with:commentable_id',
                'string',
                Rule::in(array_keys(PolymorphicRelations::commentables())),
            ],
            'commentable_id' => [
                'required_with:commentable_type',
                'ulid',
                Rule::when(
                    $modelClass !== null,
                    fn () => [
                        Rule::exists(
                            $modelClass,
                            new $modelClass()->getKeyName(),
                        )->where('workspace_id', app(WorkspaceContext::class)->idOrFail()),
                    ],
                ),
            ],
            'content' => ['sometimes', 'required', 'string'],
        ];
    }

    public function payload(Comment $comment): NewComment
    {
        $data = $this->validated();

        $id = Auth::id();

        return new NewComment(
            userId: $id,
            commentableId: $data['commentable_id'] ?? $comment->commentable_id,
            commentableType: (string) ($data['commentable_type'] ??
                $comment->commentable_type),
            content: (string) ($data['content'] ?? $comment->content),
        );
    }
}
