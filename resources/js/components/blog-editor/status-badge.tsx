import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { PostStatusValue } from '@alsbury/blog/types';

const tones: Record<PostStatusValue, string> = {
    draft: 'bg-muted text-muted-foreground',
    scheduled:
        'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    published:
        'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
};

const labels: Record<PostStatusValue, string> = {
    draft: 'Draft',
    scheduled: 'Scheduled',
    published: 'Published',
};

export function StatusBadge({ status }: { status: PostStatusValue }) {
    return (
        <Badge className={cn('border-transparent', tones[status])}>
            {labels[status]}
        </Badge>
    );
}
