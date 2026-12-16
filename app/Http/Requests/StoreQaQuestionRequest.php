<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\FailsWithFieldErrors;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQaQuestionRequest extends FormRequest
{
    use FailsWithFieldErrors;

    public const CATEGORIES = [
        'Flutter',
        'Dart',
        'JavaScript',
        'Node.js',
        'React',
        'MongoDB',
        'Firebase',
        'AI',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['title', 'description', 'category', 'author'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = trim($this->input($field));
            }
        }
        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'filled', 'max:255'],
            'description' => ['required', 'string', 'filled', 'max:10000'],
            'category' => ['required', 'string', Rule::in(self::CATEGORIES)],
            'tags' => ['required', 'array', 'min:1', 'max:12'],
            'tags.*' => ['required', 'string', 'filled', 'max:40'],
            'author' => ['sometimes', 'nullable', 'string', 'max:120'],
        ];
    }
}
