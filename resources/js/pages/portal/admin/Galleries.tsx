import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout, { List, Panel, Row, useWorkspace } from '../../../components/AdminLayout';
import DeleteButton from '../../../components/DeleteButton';
import { Button, Checkbox, Field, TextArea } from '../../../components/Fields';
import { CoverField } from '../../../components/ImagePicker';
import SeoFields from '../../../components/SeoFields';
import type { PickedImage } from '../../../types';

type Gallery = {
    id: number;
    title: string;
    slug: string;
    description: string | null;
    seo_title: string | null;
    seo_description: string | null;
    is_published: boolean;
    position: number;
    images_count: number;
    path: string;
    cover: PickedImage | null;
};

export default function Galleries({ galleries }: { galleries: Gallery[] }) {
    const { base } = useWorkspace();
    const [editing, setEditing] = useState<number | null>(null);

    return (
        <AdminLayout title="Galleries">
            <p className="mb-5">An image can be in several galleries. Moving it never changes its own address.</p>
            <List empty="No galleries yet.">
                {galleries.map((gallery) => (
                    <Row key={gallery.id}>
                        <span className="flex-1">
                            <span className="font-medium">{gallery.title}</span>{' '}
                            <span className="text-stone-600">
                                {gallery.images_count} images{gallery.is_published ? '' : ', hidden'}
                            </span>
                        </span>
                        <Link href={`${base}/media?gallery=${gallery.id}`} className="underline">
                            Images
                        </Link>
                        <Link href={`${base}/share/gallery/${gallery.id}`} className="underline">
                            Share
                        </Link>
                        <Button type="button" secondary onClick={() => setEditing(editing === gallery.id ? null : gallery.id)}>
                            {editing === gallery.id ? 'Close' : 'Edit'}
                        </Button>
                        <DeleteButton action={`${base}/galleries/${gallery.id}`} question={`Delete the gallery “${gallery.title}”? Its images stay.`} />
                        {editing === gallery.id && (
                            <div className="w-full pt-3">
                                <GalleryForm gallery={gallery} onSaved={() => setEditing(null)} />
                            </div>
                        )}
                    </Row>
                ))}
            </List>
            <Panel title="New gallery">
                <GalleryForm gallery={null} />
            </Panel>
        </AdminLayout>
    );
}

function GalleryForm({ gallery, onSaved }: { gallery: Gallery | null; onSaved?: () => void }) {
    const { base } = useWorkspace();

    return (
        <Form action={gallery ? `${base}/galleries/${gallery.id}` : `${base}/galleries`} method={gallery ? 'put' : 'post'} className="space-y-4" resetOnSuccess={!gallery} onSuccess={onSaved} options={{ preserveScroll: true }}>
            {({ errors, processing }) => (
                <>
                    <Field label="Title" name="title" defaultValue={gallery?.title} required error={errors.title} />
                    <TextArea label="Description" name="description" rows={3} defaultValue={gallery?.description ?? ''} error={errors.description} />
                    {gallery && <CoverField label="Cover" name="cover_id" initial={gallery.cover} error={errors.cover_id} />}
                    <Field label="Order" name="position" type="number" min={0} defaultValue={gallery?.position ?? 0} help="Small numbers come first." error={errors.position} />
                    <Checkbox name="is_published" value="1" defaultChecked={gallery?.is_published ?? true} label="Show on the site" />
                    <SeoFields values={gallery} errors={errors} prefix="/gallery/" />
                    <Button disabled={processing}>{gallery ? 'Save gallery' : 'Create gallery'}</Button>
                </>
            )}
        </Form>
    );
}
