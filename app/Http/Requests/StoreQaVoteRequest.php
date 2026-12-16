<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\FailsWithFieldErrors;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQaVoteRequest extends FormRequest
{
    use FailsWithFieldErrors;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['direction', 'voterKey'] as $field) {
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
            'direction' => ['required', 'string', Rule::in(['up', 'down'])],
            'voterKey' => ['required', 'string', 'min:8', 'max:64'],
        ];
    }
}
