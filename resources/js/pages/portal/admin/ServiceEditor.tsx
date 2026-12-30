import { Form, Link } from '@inertiajs/react';
import AdminLayout, { useWorkspace } from '../../../components/AdminLayout';
import DeleteButton from '../../../components/DeleteButton';
import { Button, Checkbox, Field, Select, TextArea } from '../../../components/Fields';
import { CoverField } from '../../../components/ImagePicker';
import RichTextField from '../../../components/RichTextField';
import type { PickedImage } from '../../../types';

type Props = {
    service: {
        id: number;
        name: string;
        slug: string | null;
        description: string | null;
        body: string | null;
        price_note: string | null;
        contacts: string | null;
        form_id: number | null;
        is_published: boolean;
        position: number;
        path: string;
        cover: PickedImage | null;
    } | null;
    forms: { id: number; name: string }[];
};

export default function ServiceEditor({ service, forms }: Props) {
    const { base, url } = useWorkspace();

    return (
        <AdminLayout
            title={service ? service.name : 'New service'}
            action={
                service && (
                    <span className="flex flex-wrap items-center gap-5">
                        <a href={`${url?.replace(/\/$/, '')}${service.path}`} className="underline">
                            View
                        </a>
                        <Link href={`${base}/share/service/${service.id}`} className="underline">
                            Share
                        </Link>
                        <DeleteButton action={`${base}/services/${service.id}`} question={`Delete “${service.name}”?`} />
                    </span>
                )
            }
        >
            <Form action={service ? `${base}/services/${service.id}` : `${base}/services`} method={service ? 'put' : 'post'} className="space-y-5" options={{ preserveScroll: true }}>
                {({ errors, processing }) => (
                    <>
                        <Field label="Name" name="name" defaultValue={service?.name} required error={errors.name} />
                        <TextArea label="Short description" name="description" rows={2} maxLength={500} defaultValue={service?.description ?? ''} error={errors.description} />
                        <RichTextField label="Details" name="body" initial={service?.body ?? null} error={errors.body} />
                        <Field label="Price" name="price_note" defaultValue={service?.price_note ?? ''} help="In your own words, such as “from $20 per person”." error={errors.price_note} />
                        <TextArea label="Contacts for this service" name="contacts" rows={2} defaultValue={service?.contacts ?? ''} error={errors.contacts} />
                        <Select label="Request form" name="form_id" defaultValue={service?.form_id ?? ''} help="Build forms under Forms." error={errors.form_id}>
                            <option value="">No form</option>
                            {forms.map(({ id, name }) => (
                                <option key={id} value={id}>
                                    {name}
                                </option>
                            ))}
                        </Select>
                        <CoverField label="Cover image" name="cover_id" initial={service?.cover ?? null} error={errors.cover_id} />
                        <div className="grid gap-5 sm:grid-cols-2">
                            <Field label="Address" name="slug" defaultValue={service?.slug ?? ''} help="/services/ followed by this. Empty: made from the name." error={errors.slug} />
                            <Field label="Order" name="position" type="number" min={0} defaultValue={service?.position ?? 0} help="Small numbers come first." error={errors.position} />
                        </div>
                        <Checkbox name="is_published" value="1" defaultChecked={service?.is_published ?? true} label="Show on the site" />
                        <Button disabled={processing}>{service ? 'Save service' : 'Create service'}</Button>
                    </>
                )}
            </Form>
        </AdminLayout>
    );
}
