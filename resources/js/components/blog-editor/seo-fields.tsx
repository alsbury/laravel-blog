import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import InputError from '@alsbury/blog/components/input-error';

type SeoField = 'slug' | 'excerpt' | 'meta_description' | 'canonical_url';

export function SeoFields({
    values,
    errors,
    publicUrlPlaceholder,
    onChange,
}: {
    values: Record<SeoField, string>;
    errors: Partial<Record<SeoField, string>>;
    publicUrlPlaceholder: string;
    onChange: (field: SeoField, value: string) => void;
}) {
    return (
        <div className="grid max-w-2xl gap-6">
            <div className="grid gap-2">
                <Label htmlFor="slug">Slug</Label>
                <div className="flex items-center rounded-md border border-input">
                    <span className="pl-3 text-sm text-muted-foreground">
                        /blog/
                    </span>
                    <input
                        id="slug"
                        value={values.slug}
                        placeholder="Generated from the title when left empty"
                        onChange={(event) =>
                            onChange('slug', event.target.value)
                        }
                        className="h-9 flex-1 bg-transparent px-1 text-sm outline-none"
                    />
                </div>
                <InputError message={errors.slug} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="excerpt">
                    Excerpt{' '}
                    <span className="font-normal text-muted-foreground">
                        ({values.excerpt.length}/200, required to publish)
                    </span>
                </Label>
                <Textarea
                    id="excerpt"
                    rows={3}
                    maxLength={200}
                    value={values.excerpt}
                    onChange={(event) =>
                        onChange('excerpt', event.target.value)
                    }
                />
                <InputError message={errors.excerpt} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="meta_description">
                    Meta description{' '}
                    <span className="font-normal text-muted-foreground">
                        (defaults to the Excerpt)
                    </span>
                </Label>
                <Textarea
                    id="meta_description"
                    rows={2}
                    placeholder={values.excerpt}
                    value={values.meta_description}
                    onChange={(event) =>
                        onChange('meta_description', event.target.value)
                    }
                />
                <InputError message={errors.meta_description} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="canonical_url">
                    Canonical URL{' '}
                    <span className="font-normal text-muted-foreground">
                        (defaults to this Post)
                    </span>
                </Label>
                <Input
                    id="canonical_url"
                    placeholder={publicUrlPlaceholder}
                    value={values.canonical_url}
                    onChange={(event) =>
                        onChange('canonical_url', event.target.value)
                    }
                />
                <InputError message={errors.canonical_url} />
            </div>
        </div>
    );
}
