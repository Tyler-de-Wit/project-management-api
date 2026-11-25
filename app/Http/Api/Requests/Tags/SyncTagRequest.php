<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Tags;

use App\Http\Payloads\Tags\SyncTags;
use App\Models\Task;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SyncTagRequest extends FormRequest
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
            'tag_ids' => ['required', 'array', 'min:1'],
            'tag_ids.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('tags', '_id')->where('workspace_id', app(WorkspaceContext::class)->idOrFail()),
            ],
        ];
    }

    public function payload(Task $task): SyncTags
    {
        $data = $this->validated();

        return new SyncTags(
            tagIds: (array) ($data['tag_ids'] ?? $task->tag_ids),
        );
    }
}
