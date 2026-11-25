<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Summaries;

use App\Http\Payloads\Summaries\NewTaskSummary;
use App\Models\Task;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GenerateTaskSummaryRequest extends FormRequest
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
            'detail' => [Rule::in(['simple', 'detailed'])],
        ];
    }

    /**
     * Prepare the data for validation by setting a default value for detail.
     */
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing([
            'detail' => 'simple',
        ]);
    }

    /**
     * Validate the request and create the payload.
     */
    public function payload(Task $task): NewTaskSummary
    {
        $data = $this->validated();

        return new NewTaskSummary(
            taskId: (string) $task->getKey(),
            detail: (string) $data['detail'],
        );
    }
}
