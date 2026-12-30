import { Form } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout, { Panel, useWorkspace } from '../../../components/AdminLayout';
import { Button, Checkbox, Field, TextArea } from '../../../components/Fields';
import LinksField from '../../../components/LinksField';
import RichTextField from '../../../components/RichTextField';
import type { BrandLink } from '../../../types';

type Props = {
    brand: {
        name: string;
        tagline: string | null;
        description: string | null;
        home_body: string | null;
        custom_css: string | null;
        notify_email: string | null;
        links: BrandLink[];
        theme: Record<string, string>;
        logo: string | null;
        favicon: string | null;
    };
    colours: Record<string, string>;
};

export default function Settings({ brand, colours }: Props) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title="Text and style">
            <Panel title="Text">
                <Form action={`${base}/settings`} method="put" className="space-y-5" options={{ preserveScroll: true }}>
                    {({ errors, processing }) => (
                        <>
                            <Field label="Name" name="name" defaultValue={brand.name} required error={errors.name} />
                            <Field label="Tagline" name="tagline" defaultValue={brand.tagline ?? ''} error={errors.tagline} />
                            <TextArea label="Introduction" name="description" defaultValue={brand.description ?? ''} help="On the home page and in link previews." error={errors.description} />
                            <RichTextField label="More on the home page" name="home_body" initial={brand.home_body} error={errors.home_body} />
                            <LinksField label="Contacts and social profiles. The first one becomes the main button." initial={brand.links} errors={errors} />
                            <Field label="Email for new requests and orders" name="notify_email" type="email" defaultValue={brand.notify_email ?? ''} help="Empty: every owner gets them." error={errors.notify_email} />
                            <Button disabled={processing}>Save text</Button>
                        </>
                    )}
                </Form>
            </Panel>

            <Panel title="Style">
                <Form action={`${base}/style`} method="post" className="space-y-5" options={{ preserveScroll: true }}>
                    {({ errors, processing }) => (
                        <>
                            <ImageUpload label="Logo" name="logo" current={brand.logo} help="PNG, JPEG or WebP. Replaces the name in the header." error={errors.logo} />
                            <ImageUpload label="Favicon" name="favicon" current={brand.favicon} help="The small icon in the browser tab. A square PNG works best." error={errors.favicon} />
                            <fieldset className="grid gap-4 sm:grid-cols-3">
                                <legend className="mb-1 text-sm font-medium">Colours</legend>
                                {Object.entries(colours).map(([key, label]) => (
                                    <Colour key={key} name={`theme[${key}]`} label={label} initial={brand.theme[key] ?? ''} error={errors[`theme.${key}`]} />
                                ))}
                            </fieldset>
                            <TextArea label="Custom CSS" name="custom_css" rows={12} spellCheck={false} defaultValue={brand.custom_css ?? ''} style={{ fontFamily: 'monospace', fontSize: '0.875rem' }} help="Applied to the whole site after the standard styles." error={errors.custom_css} />
                            <Button disabled={processing}>Save style</Button>
                        </>
                    )}
                </Form>
            </Panel>
        </AdminLayout>
    );
}

function ImageUpload({ label, name, current, help, error }: { label: string; name: string; current: string | null; help: string; error?: string }) {
    return (
        <div className="space-y-2">
            <Field key={current} label={label} name={name} type="file" accept="image/png,image/jpeg,image/webp" help={help} error={error} />
            {current && (
                <div className="flex items-center gap-4">
                    <img src={current} alt={`Current ${label.toLowerCase()}`} className="max-h-14 rounded bg-stone-300 p-1" />
                    <Checkbox name={`remove_${name}`} value="1" label="Remove" />
                </div>
            )}
        </div>
    );
}

function Colour({ name, label, initial, error }: { name: string; label: string; initial: string; error?: string }) {
    const [value, setValue] = useState(initial);

    return (
        <div>
            <div className="flex items-end gap-2">
                <Field label={label} name={name} value={value} onChange={(event) => setValue(event.target.value)} placeholder="standard" error={error} />
                <input type="color" aria-label={`${label}: pick a colour`} value={/^#[0-9a-f]{6}$/i.test(value) ? value : '#ffffff'} onChange={(event) => setValue(event.target.value)} className="h-10 w-12 shrink-0" />
            </div>
        </div>
    );
}
