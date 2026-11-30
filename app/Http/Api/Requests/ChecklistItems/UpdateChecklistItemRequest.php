<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\ChecklistItems;

use App\Http\Payloads\ChecklistItems\NewChecklistItem;
use App\Models\ChecklistItem;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateChecklistItemRequest extends FormRequest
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
            'label' => ['sometimes', 'required', 'string'],
            'completed' => [
                'sometimes',
                'required',
                function (
                    string $attribute,
                    mixed $value,
                    Closure $fail,
                ): void {
                    if (! in_array($value, [0, 1], true)) {
                        $fail("The {$attribute} field must be either 0 or 1.");
                    }
                },
            ],
            'task_id' => ['sometimes', 'required', 'exists:tasks,_id'],
        ];
    }

    public function payload(ChecklistItem $checklistItem): NewChecklistItem
    {
        $data = $this->validated();

        return new NewChecklistItem(
            label: (string) ($data['label'] ?? $checklistItem->label),
            completed: (int) ($data['completed'] ?? $checklistItem->completed),
            taskId: (string) ($data['task_id'] ?? $checklistItem->task_id),
        );
    }
}
