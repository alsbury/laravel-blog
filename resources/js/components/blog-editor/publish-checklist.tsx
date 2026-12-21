import { Check, Info, X } from 'lucide-react';
import { cn } from '@/lib/utils';

/**
 * A line in the publish checklist. An informational line (`info`) never
 * blocks publishing.
 */
export type PublishCheck = { label: string; ok: boolean; info?: boolean };

export function PublishChecklist({ checks }: { checks: PublishCheck[] }) {
    return (
        <ul className="grid gap-1 text-sm">
            {checks.map((check) => (
                <li
                    key={check.label}
                    className={cn(
                        'flex items-center gap-2',
                        check.ok || check.info
                            ? 'text-muted-foreground'
                            : 'text-destructive',
                    )}
                >
                    {check.info ? (
                        <Info className="size-4" />
                    ) : check.ok ? (
                        <Check className="size-4" />
                    ) : (
                        <X className="size-4" />
                    )}
                    {check.label}
                </li>
            ))}
        </ul>
    );
}
