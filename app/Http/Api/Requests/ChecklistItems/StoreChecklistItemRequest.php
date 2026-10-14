<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\ChecklistItems;

use App\Http\Payloads\ChecklistItems\NewChecklistItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreChecklistItemRequest extends FormRequest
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
            "label" => ["required", "string"],
            "completed" => ["required", "integer", "between:0,1"],
            "task_id" => ["required", Rule::exists("tasks", "id")],
        ];
    }

    public function payload(): NewChecklistItem
    {
        $data = $this->validated();

        return new NewChecklistItem(
            label: (string) $data["label"],
            completed: (bool) $data["completed"],
        );
    }
}
