<?php

namespace Alsbury\Blog\Http\Requests;

use Alsbury\Blog\Models\Post;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AuthorProfileUpdateRequest extends FormRequest
{
    public const int BIO_MAX = 500;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Post::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:'.self::BIO_MAX],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:min_width=192,min_height=192,max_width=6000,max_height=6000'],
            'linkedin_url' => ['nullable', 'url:https', 'max:255', 'regex:#^https://([a-z0-9-]+\.)?linkedin\.com/#i'],
            'website_url' => ['nullable', 'url:http,https', 'max:255'],
            'github_url' => ['nullable', 'url:https', 'max:255', 'regex:#^https://(www\.)?github\.com/#i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.dimensions' => 'The photo must be between 192 × 192 and 6000 × 6000 px.',
            'linkedin_url.regex' => 'Enter a linkedin.com profile URL.',
            'github_url.regex' => 'Enter a github.com profile URL.',
        ];
    }

    /**
     * The validated profile fields, with empty strings stored as null.
     *
     * @return array<string, string|null>
     */
    public function profileAttributes(): array
    {
        $fields = $this->safe()->only(['display_name', 'job_title', 'bio', 'linkedin_url', 'website_url', 'github_url']);

        return array_map(fn (mixed $value): ?string => is_string($value) && trim($value) !== '' ? trim($value) : null, $fields);
    }
}
