import { Field, TextArea } from './Fields';

type Values = { slug?: string | null; seo_title?: string | null; seo_description?: string | null } | null;

export default function SeoFields({ values, errors, prefix }: { values: Values; errors: Record<string, string>; prefix: string }) {
    return (
        <details className="rounded-md border border-stone-300 p-4" open={Boolean(errors.slug || errors.seo_title || errors.seo_description)}>
            <summary className="cursor-pointer font-medium">Address and search engines</summary>
            <div className="mt-4 space-y-4">
                <Field label="Address" name="slug" defaultValue={values?.slug ?? ''} help={`${prefix} followed by small letters, numbers and hyphens. Empty: made from the title. Changing it breaks links people already shared.`} error={errors.slug} />
                <Field label="Title for search and previews" name="seo_title" defaultValue={values?.seo_title ?? ''} help="Empty: the normal title is used." error={errors.seo_title} />
                <TextArea label="Description for search and previews" name="seo_description" rows={2} maxLength={320} defaultValue={values?.seo_description ?? ''} help="About 160 characters. Empty: made from the text." error={errors.seo_description} />
            </div>
        </details>
    );
}
