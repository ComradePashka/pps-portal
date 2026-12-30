import { Form, Link } from '@inertiajs/react';
import AdminLayout, { useWorkspace } from '../../../components/AdminLayout';
import DeleteButton from '../../../components/DeleteButton';
import { Button, Checkbox, Field, Select, TextArea } from '../../../components/Fields';
import { CoverField } from '../../../components/ImagePicker';
import RichTextField from '../../../components/RichTextField';
import SeoFields from '../../../components/SeoFields';
import type { PickedImage } from '../../../types';

type Props = {
    page: {
        id: number;
        title: string;
        summary: string | null;
        body: string | null;
        path: string;
        cover: PickedImage | null;
        slug?: string;
        parent_id?: number | null;
        editor_user_id?: number | null;
        form_id?: number | null;
        seo_title?: string | null;
        seo_description?: string | null;
        is_published?: boolean;
        in_menu?: boolean;
        position?: number;
    } | null;
    settings: { parents: { id: number; title: string }[]; editors: { id: number; name: string }[]; forms: { id: number; name: string }[] } | null;
};

export default function PageEditor({ page, settings }: Props) {
    const { base, url } = useWorkspace();

    return (
        <AdminLayout
            title={page ? page.title : 'New page'}
            action={
                page && (
                    <span className="flex flex-wrap items-center gap-5">
                        <a href={`${url?.replace(/\/$/, '')}${page.path}`} className="underline">
                            View
                        </a>
                        {settings && (
                            <>
                                <Link href={`${base}/share/page/${page.id}`} className="underline">
                                    Share
                                </Link>
                                <DeleteButton action={`${base}/pages/${page.id}`} question={`Delete “${page.title}”?`} />
                            </>
                        )}
                    </span>
                )
            }
        >
            <Form action={page ? `${base}/pages/${page.id}` : `${base}/pages`} method={page ? 'put' : 'post'} className="space-y-5" options={{ preserveScroll: true }}>
                {({ errors, processing }) => (
                    <>
                        <Field label="Title" name="title" defaultValue={page?.title} required error={errors.title} />
                        <TextArea label="Short summary" name="summary" rows={2} maxLength={500} defaultValue={page?.summary ?? ''} help="Shown under the title and in lists of pages." error={errors.summary} />
                        <RichTextField label="Content" name="body" initial={page?.body ?? null} error={errors.body} />
                        <CoverField label="Cover image, used in lists and link previews" name="cover_id" initial={page?.cover ?? null} error={errors.cover_id} />
                        {settings && (
                            <>
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <Select label="Inside" name="parent_id" defaultValue={page?.parent_id ?? ''} help="Choose a page to make this one part of its collection." error={errors.parent_id}>
                                        <option value="">Top level</option>
                                        {settings.parents.map(({ id, title }) => (
                                            <option key={id} value={id}>
                                                {title}
                                            </option>
                                        ))}
                                    </Select>
                                    <Select label="Artist who can edit the content" name="editor_user_id" defaultValue={page?.editor_user_id ?? ''} error={errors.editor_user_id}>
                                        <option value="">Nobody else</option>
                                        {settings.editors.map(({ id, name }) => (
                                            <option key={id} value={id}>
                                                {name}
                                            </option>
                                        ))}
                                    </Select>
                                    <Select label="Form at the end" name="form_id" defaultValue={page?.form_id ?? ''} error={errors.form_id}>
                                        <option value="">No form</option>
                                        {settings.forms.map(({ id, name }) => (
                                            <option key={id} value={id}>
                                                {name}
                                            </option>
                                        ))}
                                    </Select>
                                    <Field label="Order" name="position" type="number" min={0} defaultValue={page?.position ?? 0} help="Small numbers come first." error={errors.position} />
                                </div>
                                <Checkbox name="is_published" value="1" defaultChecked={page?.is_published ?? false} label="Published" />
                                <Checkbox name="in_menu" value="1" defaultChecked={page?.in_menu ?? false} label="Show in the site menu (top-level pages)" />
                                <SeoFields values={page} errors={errors} prefix="/" />
                            </>
                        )}
                        <Button disabled={processing}>{page ? 'Save page' : 'Create page'}</Button>
                    </>
                )}
            </Form>
        </AdminLayout>
    );
}
