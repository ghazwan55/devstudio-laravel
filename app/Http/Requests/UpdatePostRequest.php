<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\FailsWithFieldErrors;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class UpdatePostRequest extends FormRequest
{
    use FailsWithFieldErrors;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['title', 'excerpt', 'category', 'author', 'coverImage'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = trim($this->input($field));
            }
        }

        if (is_string($this->input('slug'))) {
            $merge['slug'] = Str::lower(trim($this->input('slug')));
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
            'title' => ['sometimes', 'string', 'filled', 'max:255'],
            'slug' => ['sometimes', 'string', 'filled', 'max:255'],
            'excerpt' => ['sometimes', 'string', 'filled'],
            'content' => ['sometimes', 'string', 'filled'],
            'contentJson' => ['sometimes', 'nullable', 'array'],
            'coverImage' => ['sometimes', 'nullable', 'string', 'max:2048'],
            'category' => ['sometimes', 'string', 'filled', 'max:255'],
            'author' => ['sometimes', 'string', 'filled', 'max:255'],
            'tags' => ['sometimes', 'array', 'max:10'],
            'tags.*' => ['string', 'max:30'],
            'published' => ['sometimes'],
            'publishedAt' => ['sometimes', 'nullable'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validatePublished($validator);
            $this->validatePublishedAt($validator);
            $this->validateCoverImage($validator);
            $this->validateContentJson($validator);
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.filled' => 'title cannot be empty',
            'title.string' => 'title must be a string',
            'slug.filled' => 'slug cannot be empty',
            'slug.string' => 'slug must be a string',
            'excerpt.filled' => 'excerpt cannot be empty',
            'excerpt.string' => 'excerpt must be a string',
            'content.filled' => 'content cannot be empty',
            'content.string' => 'content must be a string',
            'category.filled' => 'category cannot be empty',
            'category.string' => 'category must be a string',
            'author.filled' => 'author cannot be empty',
            'author.string' => 'author must be a string',
            'tags.array' => 'tags must be an array of at most 10 items',
            'tags.max' => 'tags must be an array of at most 10 items',
            'tags.*.string' => 'each tag must be a string',
            'tags.*.max' => 'each tag must be at most 30 characters',
        ];
    }

    private function validatePublished(Validator $validator): void
    {
        if (! $this->exists('published')) {
            return;
        }

        if (! is_bool($this->input('published'))) {
            $validator->errors()->add('published', 'published must be a boolean');
        }
    }

    private function validatePublishedAt(Validator $validator): void
    {
        if (! $this->exists('publishedAt') || $this->input('publishedAt') === null) {
            return;
        }

        if ($this->input('published') === false) {
            return;
        }

        $value = $this->input('publishedAt');
        if (! is_string($value) || strtotime($value) === false) {
            $validator->errors()->add('publishedAt', 'publishedAt must be a valid date or null');
        }
    }

    private function validateCoverImage(Validator $validator): void
    {
        if (! $this->exists('coverImage') || $this->input('coverImage') === null || $this->input('coverImage') === '') {
            return;
        }

        $value = $this->input('coverImage');
        if (! is_string($value)) {
            $validator->errors()->add('coverImage', 'coverImage must be a valid URL');

            return;
        }

        $valid = filter_var($value, FILTER_VALIDATE_URL) !== false;
        $scheme = parse_url($value, PHP_URL_SCHEME);

        if (! $valid || ! in_array($scheme, ['http', 'https'], true)) {
            $validator->errors()->add('coverImage', 'coverImage must be a valid URL');
        }
    }

    private function validateContentJson(Validator $validator): void
    {
        if (! $this->exists('contentJson') || $this->input('contentJson') === null) {
            return;
        }

        $value = $this->input('contentJson');
        if (! is_array($value) || ($value['type'] ?? null) !== 'doc') {
            $validator->errors()->add('contentJson', 'contentJson must be a TipTap document object');
        }
    }
}
