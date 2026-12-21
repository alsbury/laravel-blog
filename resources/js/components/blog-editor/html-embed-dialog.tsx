import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import InputError from '@alsbury/blog/components/input-error';
import { readHtmlEmbed } from '@alsbury/blog/lib/html-embed';

/**
 * The form for an HTML Embed Block. Mount only while open, so each opening
 * starts from the given HTML. Saving hands back the block's HTML.
 */
export function HtmlEmbedDialog({
    html: initialHtml,
    problem,
    title,
    onClose,
    onSave,
}: {
    html?: string;
    problem?: string;
    title: string;
    onClose: () => void;
    onSave: (html: string) => void;
}) {
    const [html, setHtml] = useState(initialHtml ?? '');
    const [touched, setTouched] = useState(false);
    const reading = readHtmlEmbed(html);
    const shownProblem = reading.ok
        ? undefined
        : touched
          ? reading.problem
          : (problem ?? reading.problem);

    function save() {
        setTouched(true);

        if (reading.ok) {
            onSave(reading.html);
            onClose();
        }
    }

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>{title}</DialogTitle>
                    <DialogDescription>
                        Paste the embed code a provider gives you, such as a
                        social post, podcast player, map or form. Scripts are
                        kept.
                    </DialogDescription>
                </DialogHeader>

                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        save();
                    }}
                >
                    <div className="grid gap-2">
                        <Label htmlFor="html-embed-code">Embed HTML</Label>
                        <Textarea
                            id="html-embed-code"
                            value={html}
                            rows={10}
                            placeholder="<iframe …></iframe>"
                            className="font-mono text-xs"
                            onChange={(event) => setHtml(event.target.value)}
                        />
                    </div>

                    <InputError
                        message={
                            shownProblem
                                ? `HTML embed: ${shownProblem}`
                                : undefined
                        }
                    />

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancel
                        </Button>
                        <Button type="submit">Save embed</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
