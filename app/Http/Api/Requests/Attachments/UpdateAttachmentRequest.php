<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Attachments;

use App\Http\Payloads\Attachments\NewAttachment;
use App\Models\Attachment;
use App\Support\WorkspaceContext;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateAttachmentRequest extends FormRequest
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
            'path' => ['sometimes', 'required', 'string'],
            'attachmentable_id' => ['sometimes', 'required', 'ulid', Rule::exists('tasks', '_id')->where('workspace_id', app(WorkspaceContext::class)->idOrFail())],
            'attachmentable_type' => ['sometimes', 'required', 'string', 'in:task'],
            'uploaded_by' => ['sometimes', 'required', 'ulid', Rule::exists('users', '_id')->where('workspace_id', app(WorkspaceContext::class)->idOrFail())],
            'disk' => ['sometimes', 'nullable', 'string', 'max:255'],
            'original_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'mime_type' => ['sometimes', 'nullable', 'string', 'max:255'],
            'size' => ['sometimes', 'nullable', 'integer', 'min:0'],
        ];
    }

    public function payload(Attachment $attachment): NewAttachment
    {
        $data = $this->validated();

        return new NewAttachment(
            filePath: (string) ($data['path'] ?? $attachment->path),
            attachmentableId: (string) ($data['attachmentable_id'] ?? $attachment->attachmentable_id),
            attachmentableType: (string) ($data['attachmentable_type'] ?? $attachment->attachmentable_type),
            uploadedBy: (string) ($data['uploaded_by'] ?? $attachment->uploaded_by),
            disk: $data['disk'] ?? $attachment->disk,
            originalName: $data['original_name'] ?? $attachment->original_name,
            mimeType: $data['mime_type'] ?? $attachment->mime_type,
            size: $data['size'] ?? $attachment->size,
        );
    }
}
