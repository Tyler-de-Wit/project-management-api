<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Comments;

use App\Http\Payloads\Comments\NewComment;
use App\Support\PolymorphicRelations;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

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
        // Get the type
        $alias = $this->input('commentable_type');

        // Test if the type is a string and set the model based on that type
        $modelClass = is_string($alias)
            ? PolymorphicRelations::classForCommentableAlias($alias)
            : null;

        return [
            'commentable_type' => [
                'required',
                'string',
                Rule::in(array_keys(PolymorphicRelations::commentables())),
            ],
            'commentable_id' => [
                'required',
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
            'content' => ['required', 'string'],
        ];
    }

    public function payload(): NewComment
    {
        $data = $this->validated();

        $id = Auth::id();

        return new NewComment(
            userId: $id,
            commentableId: $data['commentable_id'],
            commentableType: (string) $data['commentable_type'],
            content: (string) $data['content'],
        );
    }
}
