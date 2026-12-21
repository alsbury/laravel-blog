import { X } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';

const MAX_TAG_LENGTH = 50;

/**
 * Chips for the Post's Tags, a type-ahead over existing Tag names, and
 * "Create Tag" for a name that does not exist yet. New Tags are created when
 * the Post is saved.
 */
export function TagPicker({
    value,
    existing,
    onChange,
}: {
    value: string[];
    existing: string[];
    onChange: (tags: string[]) => void;
}) {
    const [query, setQuery] = useState('');
    const trimmed = query.trim();
    const lower = trimmed.toLowerCase();
    const chosen = new Set(value.map((tag) => tag.toLowerCase()));
    const suggestions = existing
        .filter((tag) => !chosen.has(tag.toLowerCase()))
        .filter((tag) => tag.toLowerCase().includes(lower))
        .slice(0, 8);
    const isNew =
        trimmed !== '' &&
        !chosen.has(lower) &&
        !existing.some((tag) => tag.toLowerCase() === lower);

    function add(tag: string) {
        if (!chosen.has(tag.toLowerCase())) {
            onChange([...value, tag]);
        }

        setQuery('');
    }

    return (
        <div className="grid gap-2">
            {value.length > 0 && (
                <div className="flex flex-wrap gap-1.5">
                    {value.map((tag) => (
                        <Badge key={tag} variant="secondary" className="gap-1">
                            {tag}
                            <button
                                type="button"
                                aria-label={`Remove ${tag}`}
                                onClick={() =>
                                    onChange(
                                        value.filter((item) => item !== tag),
                                    )
                                }
                            >
                                <X className="size-3" />
                            </button>
                        </Badge>
                    ))}
                </div>
            )}
            <div className="relative">
                <Input
                    value={query}
                    maxLength={MAX_TAG_LENGTH}
                    placeholder="Add a Tag"
                    aria-label="Add a Tag"
                    onChange={(event) => setQuery(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter' && trimmed !== '') {
                            event.preventDefault();
                            add(suggestions[0] ?? trimmed);
                        }
                    }}
                />
                {trimmed !== '' && (suggestions.length > 0 || isNew) && (
                    <div className="absolute z-10 mt-1 w-full rounded-md border bg-popover p-1 shadow-md">
                        {suggestions.map((tag) => (
                            <button
                                key={tag}
                                type="button"
                                className="block w-full rounded px-2 py-1 text-left text-sm hover:bg-accent"
                                onClick={() => add(tag)}
                            >
                                {tag}
                            </button>
                        ))}
                        {isNew && (
                            <button
                                type="button"
                                className="block w-full rounded px-2 py-1 text-left text-sm hover:bg-accent"
                                onClick={() => add(trimmed)}
                            >
                                Create Tag “{trimmed}”
                            </button>
                        )}
                    </div>
                )}
            </div>
        </div>
    );
}
