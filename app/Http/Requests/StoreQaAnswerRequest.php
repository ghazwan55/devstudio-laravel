<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\FailsWithFieldErrors;
use Illuminate\Foundation\Http\FormRequest;

class StoreQaAnswerRequest extends FormRequest
{
    use FailsWithFieldErrors;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['body', 'author'] as $field) {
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
            'body' => ['required', 'string', 'filled', 'max:10000'],
            'author' => ['sometimes', 'nullable', 'string', 'max:120'],
        ];
    }
}
