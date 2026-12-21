<?php

namespace Alsbury\Blog\Mcp;

use Alsbury\Blog\Contracts\McpSection;
use Alsbury\Blog\Mcp\Resources\PostTemplateResource;
use Alsbury\Blog\Mcp\Tools\CreatePostTool;
use Alsbury\Blog\Mcp\Tools\DeletePostTool;
use Alsbury\Blog\Mcp\Tools\DeleteTagTool;
use Alsbury\Blog\Mcp\Tools\ExportPostTool;
use Alsbury\Blog\Mcp\Tools\FindPostRevisionsTool;
use Alsbury\Blog\Mcp\Tools\FindPostsTool;
use Alsbury\Blog\Mcp\Tools\FindTagsTool;
use Alsbury\Blog\Mcp\Tools\GetPostRevisionTool;
use Alsbury\Blog\Mcp\Tools\GetPostTool;
use Alsbury\Blog\Mcp\Tools\GetPreviewLinkTool;
use Alsbury\Blog\Mcp\Tools\ImportPostTool;
use Alsbury\Blog\Mcp\Tools\PublishPostTool;
use Alsbury\Blog\Mcp\Tools\RenameTagTool;
use Alsbury\Blog\Mcp\Tools\RestorePostRevisionTool;
use Alsbury\Blog\Mcp\Tools\RestorePostTool;
use Alsbury\Blog\Mcp\Tools\RestoreTagTool;
use Alsbury\Blog\Mcp\Tools\UnpublishPostTool;
use Alsbury\Blog\Mcp\Tools\UpdateDraftTool;
use Alsbury\Blog\Mcp\Tools\UpdatePostTool;

/**
 * The Blog's part of an MCP server: the Blog instructions, the Post and Tag
 * tools, and the Post Document template. Tool names and inputs are public
 * API: adding a tool is a minor version, removing one or changing an input a
 * major one.
 */
class BlogMcpSection implements McpSection
{
    private const string INSTRUCTIONS = <<<'MARKDOWN'
        ## Blog

        ### Terms
        - A **Post** is an article on the Blog. Its status comes from its published date: a **Draft** has none, a **Scheduled Post** has one in the future, and a **Published Post** has one in the past.
        - To **Publish** is to give a Post a published date, now or later. "Post" is always a noun here, never a verb.
        - A **Slug** is the Post's URL segment; old Slugs keep redirecting. A **Tag** groups Posts by topic. The **Excerpt** is the short summary shown in lists and required to publish.
        - The **Featured Image** heads the Post and is optional. **Inline Images** sit in the Markdown body and need alt text to publish.
        - The **Author** is the Staff User who wrote the Post, shown by their Author Profile's display name.

        ### Confirm first
        - Confirm with the User before publishing, scheduling, unpublishing, editing a Scheduled or Published Post, deleting a Post or Tag, or restoring a Revision onto a Scheduled or Published Post. Name the Post's title and any date and time.
        - When the User says "post it", always ask: save a Draft, publish now, or schedule?
        - When `import-post` reports a Slug match, ask the User whether to update that Post or create a new one.

        ### Finding, then acting
        - Find a Post with `find-posts` and a Tag with `find-tags`, then act on it by its `id`. Every tool that reads or changes one Post or Tag takes that `id`, never a Slug or a name.
        - `find-posts` matches text in the title, Excerpt, body, Tag names and current Slug. `find-tags` lists deleted Tags only with `include_deleted`.
        - Two exceptions: `import-post` matches a Post Document to a Post by its Slug, and `tags` on a Post are Tag names.

        ### Conventions
        - Dates are ISO 8601. Without an offset they are read in the Blog timezone, :timezone.
        - Send only the fields that change.
        - Agents can't add images. Wherever one belongs, write an HTML comment in the body, `<!-- image: what it shows; alt: suggested alt text -->`, and list those spots in your reply. The User uploads the images in the editor afterwards.
        - Special blocks are fenced code blocks whose language is namespaced under `embed:`. Bare language tags such as `php` stay standard Markdown code blocks.
        - To place a YouTube or Vimeo video, write a fenced code block labelled `embed:video` with `key: value` lines: `url` and `title` are required, `caption` and `start` (`90` or `1:30`) are optional, and nothing else is allowed. A save with an invalid one is refused with a message naming the block; fix it and save again.
        - To place an embed code a provider gives you, such as a social post, podcast player, map or form, write a fenced code block labelled `embed:html` holding the HTML exactly as given, scripts included. It renders as that HTML. Raw HTML anywhere else in the body is stripped. For YouTube and Vimeo, use an `embed:video` block instead.
        - To place one uploaded image, write a fenced code block labelled `embed:image` with `url` and `alt`, and optional `caption`. The url must be an uploaded Blog image, and alt text is required to publish.
        - To group images already uploaded to the Post, write a fenced code block labelled `embed:gallery`: `layout` (`side-by-side`, `grid`, `masonry` or `carousel`), optional `columns` (2 to 4, for grid and masonry) and `caption`, and `images`, a list of items with `url`, `alt` and optional `caption`. Every url must be an uploaded Blog image, and every image needs alt text to publish.
        - The Featured Image is optional; mention when a Post has none.
        - Fix every problem in `publish_problems` before publishing.
        - Write new Posts in the format of the `post-template` resource. `import-post` never publishes; when it returns a `suggested_published_at`, offer to publish the Post with that date.
        - To get feedback on a Draft or Scheduled Post before publishing, share its Preview Link from `get-preview-link`. Anyone with the link can read the Post without signing in.
        - A restored Post is always a Draft. When `restore-post` returns a `previous_published_at`, offer to republish the Post with that date.
        - To undo a change to a Post's content, restore an earlier Revision with `restore-post-revision`. Tell the User about any `dropped_tags`.
        - Deleting a Post or Tag keeps it, and it can be restored. Nothing here deletes permanently; that is done in the dashboard.
        MARKDOWN;

    public function instructions(): string
    {
        return str_replace(':timezone', (string) config('blog.timezone'), self::INSTRUCTIONS);
    }

    public function tools(): array
    {
        return [
            FindPostsTool::class,
            GetPostTool::class,
            GetPreviewLinkTool::class,
            ExportPostTool::class,
            FindTagsTool::class,
            CreatePostTool::class,
            ImportPostTool::class,
            UpdateDraftTool::class,
            UpdatePostTool::class,
            PublishPostTool::class,
            UnpublishPostTool::class,
            DeletePostTool::class,
            RestorePostTool::class,
            RenameTagTool::class,
            DeleteTagTool::class,
            RestoreTagTool::class,
            FindPostRevisionsTool::class,
            GetPostRevisionTool::class,
            RestorePostRevisionTool::class,
        ];
    }

    public function resources(): array
    {
        return [
            PostTemplateResource::class,
        ];
    }
}
