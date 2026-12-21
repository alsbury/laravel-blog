<?php

namespace Alsbury\Blog\Actions;

use Alsbury\Blog\Contracts\BlogAuthor;
use Alsbury\Blog\Enums\RevisionSource;
use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostRevision;
use Alsbury\Blog\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Puts a Post's content back as a Revision recorded it, as a new save that
 * can itself be undone.
 */
class RestorePostRevision
{
    public function __construct(private SavePost $savePost) {}

    /**
     * Save the Revision's snapshot through {@see SavePost} with source
     * `restored`. The Post keeps its current Slug and published date, and
     * Tags no longer held under the Revision's names are left off and
     * reported.
     *
     * @return array{post: Post, dropped_tags: list<string>}
     *
     * @throws ValidationException
     */
    public function handle(Model&BlogAuthor $actor, Post $post, PostRevision $revision, ?string $agentConnectionId = null): array
    {
        $snapshot = $revision->snapshot();
        unset($snapshot['slug']);

        ['kept' => $snapshot['tags'], 'dropped' => $droppedTags] = self::tagsOf($revision);

        $post = $this->savePost->handle(
            $actor,
            $post,
            $snapshot,
            source: RevisionSource::Restored,
            restoredFrom: $revision,
            agentConnectionId: $agentConnectionId,
        );

        return ['post' => $post, 'dropped_tags' => $droppedTags];
    }

    /**
     * The Revision's Tags a restore keeps, by their current names, and the
     * names it leaves off because no Tag holds them now: the Tag has been
     * deleted, deleted permanently, or renamed since. A restore never
     * creates a Tag.
     *
     * @return array{kept: list<string>, dropped: list<string>}
     */
    public static function tagsOf(PostRevision $revision): array
    {
        $kept = [];
        $dropped = [];

        foreach ($revision->tags as $name) {
            $tag = Tag::query()->named($name)->first();

            if ($tag === null) {
                $dropped[] = $name;
            } else {
                $kept[] = $tag->name;
            }
        }

        return ['kept' => $kept, 'dropped' => $dropped];
    }
}
