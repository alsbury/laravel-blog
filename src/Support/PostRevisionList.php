<?php

namespace Alsbury\Blog\Support;

use Alsbury\Blog\Models\Post;
use Alsbury\Blog\Models\PostRevision;
use SebastianBergmann\Diff\Differ;
use SebastianBergmann\Diff\Output\UnifiedDiffOutputBuilder;

/**
 * A Post's Revisions as the editor shows them: what each save changed, and
 * a per-field diff of any one of them.
 */
final class PostRevisionList
{
    /**
     * Each Revision, newest first, with the fields it changed from the one
     * before it.
     *
     * @return list<array{id: int, created_at: string|null, author: string, agent: string|null, source: string, restored_from_revision_id: int|null, changed: list<string>}>
     */
    public function summaries(Post $post): array
    {
        $previous = $this->emptySnapshot();
        $summaries = [];

        foreach ($post->revisions()->with(['user.authorProfile', 'agentConnection'])->oldest('id')->get() as $revision) {
            $snapshot = $revision->snapshot();

            $summaries[] = [
                'id' => $revision->id,
                'created_at' => BlogDate::local($revision->created_at)?->toIso8601String(),
                'author' => $revision->user->bylineName(),
                'agent' => $this->agentName($revision),
                'source' => $revision->source->value,
                'restored_from_revision_id' => $revision->restored_from_revision_id,
                'changed' => PostRevision::changedFields($previous, $snapshot),
            ];

            $previous = $snapshot;
        }

        return array_reverse($summaries);
    }

    /**
     * A unified diff of each field that differs between the Revision and
     * the Revision before it, or, comparing with the current Post, between
     * the Revision and the Post as it is now.
     *
     * @return array{revision_id: int, compare: 'previous'|'current', fields: list<array{field: string, diff: string}>}
     */
    public function diff(Post $post, PostRevision $revision, bool $againstCurrent): array
    {
        if ($againstCurrent) {
            [$before, $after] = [$revision->snapshot(), PostRevision::snapshotOf($post)];
        } else {
            $previous = $post->revisions()->where('id', '<', $revision->id)->latest('id')->first();
            [$before, $after] = [$previous?->snapshot() ?? $this->emptySnapshot(), $revision->snapshot()];
        }

        $differ = new Differ(new UnifiedDiffOutputBuilder(''));

        return [
            'revision_id' => $revision->id,
            'compare' => $againstCurrent ? 'current' : 'previous',
            'fields' => array_map(fn (string $field): array => [
                'field' => $field,
                'diff' => $differ->diff($this->asText($before[$field]), $this->asText($after[$field])),
            ], PostRevision::changedFields($before, $after)),
        ];
    }

    /**
     * The name of the Agent a Revision's save came through, kept generic
     * once that Agent Connection is revoked.
     */
    private function agentName(PostRevision $revision): ?string
    {
        if ($revision->agent_connection_id === null) {
            return null;
        }

        return $revision->agentConnection->name ?? 'a revoked Agent';
    }

    /**
     * A field's value as lines of text, each ending in a newline so the
     * last line diffs like any other.
     */
    private function asText(mixed $value): string
    {
        $text = is_array($value) ? implode("\n", $value) : (string) $value;

        return $text === '' ? '' : rtrim($text, "\n")."\n";
    }

    /**
     * What the first Revision of a Post is compared with.
     *
     * @return array<string, mixed>
     */
    private function emptySnapshot(): array
    {
        return [...array_fill_keys(PostRevision::SNAPSHOT_FIELDS, null), 'body' => '', 'tags' => []];
    }
}
