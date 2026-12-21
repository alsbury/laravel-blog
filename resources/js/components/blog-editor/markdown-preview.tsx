import { PostBody } from '@alsbury/blog/components/PostBody';

/**
 * The rendered body, styled exactly as on the public Post.
 */
export function MarkdownPreview({
    html,
    processing,
}: {
    html: string;
    processing: boolean;
}) {
    return (
        <div className="relative min-h-[24rem] overflow-auto rounded-md border p-6">
            {processing && (
                <span className="absolute top-2 right-3 text-xs text-muted-foreground">
                    Updating…
                </span>
            )}
            <PostBody html={html} />
        </div>
    );
}
