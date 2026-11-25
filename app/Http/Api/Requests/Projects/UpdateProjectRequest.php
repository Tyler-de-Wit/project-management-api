<?php

declare(strict_types=1);

namespace App\Http\Api\Requests\Projects;

use App\Http\Payloads\Projects\NewProject;
use App\Models\Project;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateProjectRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string'],
            'description' => ['sometimes', 'required', 'string'],
        ];
    }

    public function payload(Project $project): NewProject
    {
        $data = $this->validated();

        return new NewProject(
            name: (string) ($data['name'] ?? $project->name),
            description: (string) ($data['description'] ??
                $project->description),
        );
    }
}
