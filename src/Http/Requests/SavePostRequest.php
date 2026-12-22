<?php

namespace Alsbury\Blog\Http\Requests;

use Alsbury\Blog\Enums\RevisionSource;
use Alsbury\Blog\Support\BlogDate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Saving a Post from the editor. The editor sends every field; the rules
 * for saving a Post live in SavePost, so this only reads the publish date,
 * entered in the Blog timezone.
 */
class SavePostRequest extends FormRequest
{
    /**
     * The format of the editor's publish date field, in the Blog timezone.
     */
    public const string EDITOR_DATE_FORMAT = 'Y-m-d\TH:i';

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
            'published_at' => ['nullable', 'date_format:'.self::EDITOR_DATE_FORMAT],
            'imported' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Imported when the editor was filled from a Post Document, else Edited.
     */
    public function revisionSource(): RevisionSource
    {
        return $this->boolean('imported') ? RevisionSource::Imported : RevisionSource::Edited;
    }

    /**
     * The editor's fields as changes for SavePost, with the publish date in UTC.
     *
     * @return array{title: mixed, slug: mixed, excerpt: mixed, body: mixed, meta_description: mixed, canonical_url: mixed, featured: mixed, featured_image_id: mixed, featured_image_alt: mixed, social_image_id: mixed, social_image_alt: mixed, published_at: CarbonImmutable|null, tags?: mixed}
     */
    public function postChanges(): array
    {
        $publishedAt = $this->validated('published_at');

        $changes = [
            'title' => $this->input('title'),
            'slug' => $this->input('slug'),
            'excerpt' => $this->input('excerpt'),
            'body' => $this->input('body'),
            'meta_description' => $this->input('meta_description'),
            'canonical_url' => $this->input('canonical_url'),
            'featured' => $this->boolean('featured'),
            'featured_image_id' => $this->input('featured_image_id'),
            'featured_image_alt' => $this->input('featured_image_alt'),
            'social_image_id' => $this->input('social_image_id'),
            'social_image_alt' => $this->input('social_image_alt'),
            'published_at' => $publishedAt === null
                ? null
                : CarbonImmutable::createFromFormat(self::EDITOR_DATE_FORMAT, $publishedAt, BlogDate::timezone())?->utc(),
        ];

        if ($this->exists('tags')) {
            $changes['tags'] = $this->input('tags');
        }

        return $changes;
    }
}
