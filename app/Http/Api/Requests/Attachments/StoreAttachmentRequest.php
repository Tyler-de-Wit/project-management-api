<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Attachments;

use App\Http\Payloads\Attachments\NewAttachment;
use App\Support\WorkspaceContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreAttachmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'path' => ['required', 'string'],
            'attachmentable_id' => ['required', 'ulid', Rule::exists('tasks', '_id')->where('workspace_id', app(WorkspaceContext::class)->idOrFail())],
            'attachmentable_type' => ['required', 'string', 'in:task'],
            'uploaded_by' => ['required', 'ulid', Rule::exists('users', '_id')->where('workspace_id', app(WorkspaceContext::class)->idOrFail())],
            'disk' => ['nullable', 'string', 'max:255'],
            'original_name' => ['nullable', 'string', 'max:255'],
            'mime_type' => ['nullable', 'string', 'max:255'],
            'size' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function payload(): NewAttachment
    {
        $data = $this->validated();

        return new NewAttachment(
            filePath: (string) $data['path'],
            attachmentableId: (string) $data['attachmentable_id'],
            attachmentableType: (string) $data['attachmentable_type'],
            uploadedBy: (string) $data['uploaded_by'],
            disk: $data['disk'] ?? '',
            originalName: $data['original_name'] ?? '',
            mimeType: $data['mime_type'] ?? null,
            size: $data['size'] ?? null,
        );
    }
}
