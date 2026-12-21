<?php

namespace Alsbury\Blog\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Saving a Tag from the dashboard, which sends its name and Slug together.
 * The rules for a Tag's name and Slug live in SaveTag, so this only checks
 * that both arrived.
 */
class SaveTagRequest extends FormRequest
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
        return [
            'name' => ['required', 'string'],
            'slug' => ['required', 'string'],
        ];
    }

    /**
     * The dashboard's fields as changes for SaveTag.
     *
     * @return array{name: string, slug: string}
     */
    public function tagChanges(): array
    {
        return [
            'name' => $this->string('name')->value(),
            'slug' => $this->string('slug')->value(),
        ];
    }
}
