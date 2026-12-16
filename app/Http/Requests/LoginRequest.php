<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\FailsWithFieldErrors;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    use FailsWithFieldErrors;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => Str::lower(trim($this->input('email'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'email is required',
            'email.string' => 'email is required and must be a string',
            'password.required' => 'password is required',
            'password.string' => 'password is required and must be a string',
        ];
    }
}
