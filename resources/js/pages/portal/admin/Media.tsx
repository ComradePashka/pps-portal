import { Form, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout, { List, Panel, Row, useWorkspace } from '../../../components/AdminLayout';
import DeleteButton from '../../../components/DeleteButton';
import { Button, Checkbox, Field, TextArea } from '../../../components/Fields';
import Pager from '../../../components/Pager';
import type { Media as Image, Pages, SharedProps } from '../../../types';

type GalleryOption = { id: number; title: string };
type AdminImage = Image & { tagText: string; galleryIds: number[]; inGallery: boolean; editable: boolean; removable: boolean };
type Props = {
    creditName: string;
    images: AdminImage[];
    pages: Pages;
    filter: { q: string; gallery: string };
    galleries: GalleryOption[];
    tags: { id: number; name: string; is_default: boolean }[];
    reusable: { id: string; alt_text: string; original_name: string }[];
};

export default function Media({ creditName, images, pages, filter, galleries, tags, reusable }: Props) {
    const { base, manages } = useWorkspace();

    return (
        <AdminLayout title="Images">
            <Upload creditName={creditName} galleries={galleries} />

            <Panel title="On the site">
                <Form action={`${base}/media`} method="get" className="mb-5 flex flex-wrap gap-3">
                    <input type="search" name="q" defaultValue={filter.q} placeholder="Name, description or tag" aria-label="Search images" className="min-w-0 flex-1 rounded-md border border-stone-400 bg-white px-3 py-2" />
                    <select name="gallery" defaultValue={filter.gallery} aria-label="Gallery" className="rounded-md border border-stone-400 bg-white px-3 py-2">
                        <option value="">All galleries</option>
                        {galleries.map(({ id, title }) => (
                            <option key={id} value={id}>
                                {title}
                            </option>
                        ))}
                    </select>
                    <Button secondary>Search</Button>
                </Form>
                {images.length === 0 && <p>{filter.q || filter.gallery ? 'Nothing matches.' : 'Nothing published yet.'}</p>}
                <ul className="space-y-6">
                    {images.map((image) => (
                        <ImageCard key={image.useId} image={image} galleries={galleries} />
                    ))}
                </ul>
                <Pager pages={pages} />
            </Panel>

            {manages && (
                <Panel title="Default tags">
                    <Form action={`${base}/default-tags`} method="put" className="max-w-xl space-y-4" options={{ preserveScroll: true }}>
                        {({ errors, processing }) => (
                            <>
                                <Field label="Tags for new images" name="tags" defaultValue={tags.filter((tag) => tag.is_default).map(({ name }) => name).join(', ')} help="Separate with commas. You can change or remove them on each image." error={errors.tags} />
                                <Button disabled={processing}>Save default tags</Button>
                            </>
                        )}
                    </Form>
                </Panel>
            )}

            {reusable.length > 0 && (
                <Panel title="Your other images">
                    <List empty="">
                        {reusable.map((asset) => (
                            <Row key={asset.id}>
                                <span className="flex-1">
                                    {asset.alt_text} <span className="text-sm text-stone-600">({asset.original_name})</span>
                                </span>
                                <Form action={`${base}/media/${asset.id}`} method="post">
                                    <Button secondary>Publish here</Button>
                                </Form>
                            </Row>
                        ))}
                    </List>
                </Panel>
            )}
        </AdminLayout>
    );
}

/** Sends the files one after another, so a long list never runs into a time limit. */
function Upload({ creditName, galleries }: { creditName: string; galleries: GalleryOption[] }) {
    const { base } = useWorkspace();
    const { errors } = usePage<SharedProps>().props;
    const [progress, setProgress] = useState<{ done: number; total: number } | null>(null);
    const [failed, setFailed] = useState<string[]>([]);

    const send = async (form: HTMLFormElement) => {
        const shared = new FormData(form);
        const files = shared.getAll('image') as File[];
        const problems: string[] = [];
        shared.delete('image');
        setFailed([]);

        for (const [index, file] of files.entries()) {
            setProgress({ done: index, total: files.length });
            const data = new FormData();
            shared.forEach((value, key) => data.append(key, value));
            data.append('image', file);

            await new Promise<void>((resolve) => {
                let sent = false;
                router.post(`${base}/media`, data, {
                    preserveScroll: true,
                    preserveState: true,
                    onSuccess: () => {
                        sent = true;
                    },
                    onFinish: () => {
                        if (!sent) {
                            problems.push(file.name);
                        }
                        resolve();
                    },
                });
            });
        }

        setProgress(null);
        setFailed(problems);

        if (problems.length === 0) {
            form.reset();
        }
    };

    return (
        <Panel title="Publish images">
            <form
                className="space-y-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    void send(event.currentTarget);
                }}
            >
                <Field label="Images (JPEG, PNG or WebP, up to 20 MB each)" name="image" type="file" multiple accept="image/jpeg,image/png,image/webp" required error={errors.image} />
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Title (optional)" name="title" error={errors.title} />
                    <Field label="What the image shows" name="alt_text" required error={errors.alt_text} help="For search engines and people who cannot see it." />
                    <Field label="Made by" name="credit_name" defaultValue={creditName} required error={errors.credit_name} />
                    <Field label="Their role" name="credit_role" defaultValue="Artist" required error={errors.credit_role} />
                </div>
                {galleries.length > 0 && (
                    <label className="block">
                        <span className="mb-1 block text-sm font-medium">Gallery</span>
                        <select name="gallery_id" className="rounded-md border border-stone-400 bg-white px-3 py-2">
                            <option value="">None</option>
                            {galleries.map(({ id, title }) => (
                                <option key={id} value={id}>
                                    {title}
                                </option>
                            ))}
                        </select>
                    </label>
                )}
                <Checkbox name="hidden" value="1" label="Keep out of the main gallery, for example a product photo" />
                <Button disabled={progress !== null}>{progress ? `Publishing ${progress.done + 1} of ${progress.total}` : 'Publish'}</Button>
                {failed.length > 0 && <p role="alert" className="text-red-700">Not published: {failed.join(', ')}</p>}
            </form>
        </Panel>
    );
}

function ImageCard({ image, galleries }: { image: AdminImage; galleries: GalleryOption[] }) {
    const { base, manages } = useWorkspace();
    const [editing, setEditing] = useState(false);

    return (
        <li className="border-t border-stone-200 pt-6">
            <div className="flex flex-wrap items-start gap-4">
                <img src={image.small} alt="" loading="lazy" className="size-28 rounded object-cover" />
                <div className="min-w-48 flex-1">
                    <p className="font-medium">{image.title ?? image.alt}</p>
                    <p className="text-sm text-stone-600">{image.credits.map(({ name, role }) => `${name} (${role})`).join(', ')}</p>
                    {image.tagText && <p className="text-sm">Tags: {image.tagText}</p>}
                    {!image.inGallery && <p className="text-sm">Not in the main gallery</p>}
                </div>
                <div className="flex flex-wrap items-center gap-3">
                    {image.editable && (
                        <Button type="button" secondary onClick={() => setEditing(!editing)}>
                            {editing ? 'Close' : 'Edit'}
                        </Button>
                    )}
                    {manages && (
                        <Link href={`${base}/share/image/${image.useId}`} className="underline">
                            Share
                        </Link>
                    )}
                    {image.removable && (
                        <DeleteButton action={`/brand-media/${image.useId}`} question="Remove this image from the Brand? The original is kept.">
                            Remove
                        </DeleteButton>
                    )}
                </div>
            </div>
            {editing && (
                <Form action={`${base}/media/${image.useId}`} method="put" className="mt-4 space-y-4" options={{ preserveScroll: true }} onSuccess={() => setEditing(false)}>
                    {({ errors, processing }) => (
                        <>
                            <Field label="Title" name="title" defaultValue={image.title ?? ''} error={errors.title} />
                            <Field label="What the image shows" name="alt_text" defaultValue={image.alt} required error={errors.alt_text} />
                            <TextArea label="Description" name="description" defaultValue={image.description ?? ''} error={errors.description} />
                            <Field label="Tags" name="tags" defaultValue={image.tagText} help="Separate with commas. Leave empty for no tags." error={errors.tags} />
                            {galleries.length > 0 && (
                                <fieldset className="flex flex-wrap gap-x-6 gap-y-2">
                                    <legend className="mb-1 text-sm font-medium">Galleries</legend>
                                    {galleries.map(({ id, title }) => (
                                        <Checkbox key={id} name="galleries[]" value={id} defaultChecked={image.galleryIds.includes(id)} label={title} />
                                    ))}
                                </fieldset>
                            )}
                            <Checkbox name="in_gallery" value="1" defaultChecked={image.inGallery} label="Show in the main gallery" />
                            <Button disabled={processing}>Save image</Button>
                        </>
                    )}
                </Form>
            )}
        </li>
    );
}
