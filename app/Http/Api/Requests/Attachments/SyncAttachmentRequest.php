<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Attachments;

use App\Http\Payloads\Attachments\SyncAttachments;
use App\Models\Task;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class SyncAttachmentRequest extends FormRequest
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
            'attachment_ids' => ['present', 'array'],
            'attachment_ids.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('attachments', '_id')
                    ->where('workspace_id', app(WorkspaceContext::class)->idOrFail())
                    ->whereNull('deleted_at'),
            ],
        ];
    }

    public function payload(Task $task): SyncAttachments
    {
        $data = $this->validated();

        return new SyncAttachments(
            attachmentIds: $data['attachment_ids'],
        );
    }
}
