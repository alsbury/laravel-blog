<?php

namespace Alsbury\Blog\Actions;

use Alsbury\Blog\Models\Tag;
use Alsbury\Blog\Support\Slug;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Renames a Tag or changes its Slug, keeping both unique among all Tags,
 * deleted ones included.
 */
class SaveTag
{
    /**
     * Update a Tag from partial changes: a key that is absent leaves its
     * field unchanged.
     *
     * @param  array{name?: string, slug?: string}  $changes
     *
     * @throws ValidationException
     */
    public function handle(Tag $tag, array $changes): Tag
    {
        $validated = Validator::make($changes, [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:'.Tag::MAX_NAME_LENGTH,
                function (string $attribute, mixed $value, Closure $fail) use ($tag): void {
                    $taken = Tag::withTrashed()->named((string) $value)
                        ->whereKeyNot($tag->id)
                        ->exists();

                    if ($taken) {
                        $fail('Another Tag already has this name.');
                    }
                },
            ],
            'slug' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                'regex:'.Slug::PATTERN,
                Rule::unique(Tag::class, 'slug')->ignore($tag->id),
            ],
        ], [
            'slug.regex' => Slug::FORMAT_MESSAGE,
        ])->validate();

        $tag->update($validated);

        return $tag;
    }
}
