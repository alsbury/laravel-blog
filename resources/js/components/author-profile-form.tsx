import { Form } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import Heading from '@alsbury/blog/components/heading';
import InputError from '@alsbury/blog/components/input-error';
import type { AuthorProfileForm as AuthorProfileFormProps } from '@alsbury/blog/types';

const BIO_MAX = 500;

const LINK_FIELDS = [
    {
        name: 'linkedin_url',
        label: 'LinkedIn',
        placeholder: 'https://www.linkedin.com/in/…',
    },
    { name: 'website_url', label: 'Website', placeholder: 'https://…' },
    {
        name: 'github_url',
        label: 'GitHub',
        placeholder: 'https://github.com/…',
    },
] as const;

/**
 * The public profile shown on the Posts a Staff User writes. Saving it
 * creates the profile the first time.
 */
export default function AuthorProfileForm({
    values: profile,
    urls,
}: AuthorProfileFormProps) {
    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Author profile"
                description="How you appear on the Posts you write"
            />

            <Form
                action={urls.update}
                method="post"
                options={{ preserveScroll: true }}
                resetOnSuccess={['photo']}
                className="space-y-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="display_name">Display name</Label>
                            <Input
                                id="display_name"
                                name="display_name"
                                defaultValue={profile.display_name ?? ''}
                                required
                            />
                            <InputError message={errors.display_name} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="job_title">Job title</Label>
                            <Input
                                id="job_title"
                                name="job_title"
                                defaultValue={profile.job_title ?? ''}
                                placeholder="Founder, Alsbury LLC"
                            />
                            <InputError message={errors.job_title} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="bio">Bio</Label>
                            <Textarea
                                id="bio"
                                name="bio"
                                rows={4}
                                maxLength={BIO_MAX}
                                defaultValue={profile.bio ?? ''}
                                placeholder="A few sentences about you and your work"
                            />
                            <p className="text-xs text-muted-foreground">
                                Plain text, up to {BIO_MAX} characters.
                            </p>
                            <InputError message={errors.bio} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="photo">Photo</Label>
                            <div className="flex items-center gap-4">
                                {profile.photo_url && (
                                    <img
                                        src={profile.photo_url}
                                        alt={profile.display_name ?? ''}
                                        className="size-16 rounded-full object-cover"
                                    />
                                )}
                                <Input
                                    id="photo"
                                    name="photo"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                />
                            </div>
                            <p className="text-xs text-muted-foreground">
                                JPEG, PNG, or WebP, 192 to 6000 px on each side
                                and up to 10 MB. It is cropped square.
                            </p>
                            <InputError message={errors.photo} />
                        </div>

                        {LINK_FIELDS.map((field) => (
                            <div key={field.name} className="grid gap-2">
                                <Label htmlFor={field.name}>
                                    {field.label}
                                </Label>
                                <Input
                                    id={field.name}
                                    name={field.name}
                                    type="url"
                                    defaultValue={profile[field.name] ?? ''}
                                    placeholder={field.placeholder}
                                />
                                <InputError message={errors[field.name]} />
                            </div>
                        ))}

                        <Button
                            disabled={processing}
                            data-test="update-author-profile-button"
                        >
                            Save author profile
                        </Button>
                    </>
                )}
            </Form>

            {profile.photo_url && (
                <Form
                    action={urls.removePhoto}
                    method="delete"
                    options={{ preserveScroll: true }}
                >
                    {({ processing }) => (
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={processing}
                        >
                            Remove photo
                        </Button>
                    )}
                </Form>
            )}
        </div>
    );
}
