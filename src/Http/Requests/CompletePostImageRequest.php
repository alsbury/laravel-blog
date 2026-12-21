<?php

namespace Alsbury\Blog\Http\Requests;

use Alsbury\Blog\Enums\PostImagePurpose;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompletePostImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $prefix = preg_quote((string) config('blog.media.upload_prefix'), '#');

        return [
            'key' => ['required', 'string', 'regex:#^'.$prefix.'/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.(jpg|png|webp)$#'],
            'purpose' => ['required', Rule::enum(PostImagePurpose::class)],
        ];
    }

    public function purpose(): PostImagePurpose
    {
        return $this->enum('purpose', PostImagePurpose::class) ?? PostImagePurpose::Inline;
    }
}
