<?php

namespace Alsbury\Blog\Http\Requests;

use Alsbury\Blog\Enums\OnExistingPost;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Importing a Post Document into the editor. `on_existing` answers what to do
 * when its Slug matches a Post: update that Post, or create a new one.
 */
class ImportPostRequest extends FormRequest
{
    public const int MAX_KILOBYTES = 1024;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:md,markdown', 'max:'.self::MAX_KILOBYTES],
            'on_existing' => ['nullable', Rule::enum(OnExistingPost::class)],
        ];
    }

    /**
     * What to do when the document's Slug belongs to a Post, if chosen yet.
     */
    public function onExisting(): ?OnExistingPost
    {
        return $this->enum('on_existing', OnExistingPost::class);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Choose a Markdown file to import.',
            'file.extensions' => 'Choose a .md or .markdown file.',
            'file.max' => 'The file must be 1 MB or smaller.',
            'on_existing.enum' => 'Choose whether to update the Post or create a new one.',
        ];
    }
}
