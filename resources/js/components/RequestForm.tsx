import { Form, usePage } from '@inertiajs/react';
import type { FormField, RequestFormData, SharedProps } from '../types';

const control = 'w-full rounded-sm border border-(--line) bg-transparent px-3 py-2';

/**
 * A form that an owner built. The server checks every answer again.
 */
export default function RequestForm({ form, serviceId }: { form: RequestFormData; serviceId?: number }) {
    const { status } = usePage<SharedProps>().props;

    return (
        <section className="max-w-2xl">
            {form.intro && <p className="mb-6 text-lg whitespace-pre-line">{form.intro}</p>}
            {status ? (
                <p role="status" className="rounded-sm border border-(--accent) p-5 text-lg">
                    {status}
                </p>
            ) : (
                <Form action={`/forms/${form.id}`} method="post" className="space-y-5" options={{ preserveScroll: true }}>
                    {({ errors, processing, progress }) => (
                        <>
                            {serviceId && <input type="hidden" name="service_id" value={serviceId} />}
                            <p className="hidden" aria-hidden="true">
                                <label>
                                    Leave this empty <input name="website" tabIndex={-1} autoComplete="off" />
                                </label>
                            </p>
                            <Question label="Your name" name="name" required error={errors.name}>
                                <input name="name" required autoComplete="name" maxLength={255} className={control} />
                            </Question>
                            <div className="grid gap-5 sm:grid-cols-2">
                                <Question label="Email" name="email" error={errors.email}>
                                    <input name="email" type="email" autoComplete="email" className={control} />
                                </Question>
                                <Question label="Phone or messenger" name="phone" error={errors.phone}>
                                    <input name="phone" autoComplete="tel" className={control} />
                                </Question>
                            </div>
                            {form.fields.map((field) => (
                                <Answer key={field.key} field={field} errors={errors} />
                            ))}
                            <button disabled={processing} className="rounded-sm bg-(--accent) px-6 py-3 font-semibold text-(--accent-ink) disabled:opacity-60">
                                {progress ? `Sending ${progress.percentage}%` : form.submit_label}
                            </button>
                        </>
                    )}
                </Form>
            )}
        </section>
    );
}

function Question({ label, required, help, error, group = false, children }: { label: string; name: string; required?: boolean; help?: string | null; error?: string; group?: boolean; children: React.ReactNode }) {
    const Tag = group ? 'fieldset' : 'label';
    const Label = group ? 'legend' : 'span';

    return (
        <Tag className="block">
            <Label className="mb-1 block font-medium">
                {label}
                {!required && <span className="font-normal text-(--muted)"> (optional)</span>}
            </Label>
            {help && <span className="mb-2 block text-sm text-(--muted)">{help}</span>}
            {children}
            {error && (
                <span role="alert" className="mt-1 block font-medium">
                    {error}
                </span>
            )}
        </Tag>
    );
}

function Answer({ field, errors }: { field: FormField; errors: Record<string, string> }) {
    const name = `answers[${field.key}]`;
    const path = `answers.${field.key}`;
    const error = errors[path] ?? Object.entries(errors).find(([key]) => key.startsWith(`${path}.`))?.[1];
    const common = { name, required: field.required, className: control };

    if (field.type === 'checkbox') {
        return (
            <div>
                <label className="flex items-start gap-3">
                    <input type="checkbox" name={name} required={field.required} className="mt-1.5" />
                    <span>
                        {field.label}
                        {field.help && <span className="block text-sm text-(--muted)">{field.help}</span>}
                    </span>
                </label>
                {error && <p role="alert" className="mt-1 font-medium">{error}</p>}
            </div>
        );
    }

    return (
        <Question label={field.label} name={name} required={field.required} help={field.help} error={error} group={field.type === 'checkboxes'}>
            {field.type === 'textarea' ? (
                <textarea rows={4} maxLength={5000} {...common} />
            ) : field.type === 'select' ? (
                <select {...common} defaultValue="">
                    <option value="" disabled={field.required} className="text-black">
                        Choose
                    </option>
                    {field.options.map((option) => (
                        <option key={option} className="text-black">
                            {option}
                        </option>
                    ))}
                </select>
            ) : field.type === 'checkboxes' ? (
                <span className="flex flex-wrap gap-x-6 gap-y-2">
                    {field.options.map((option) => (
                        <label key={option} className="flex items-center gap-2">
                            <input type="checkbox" name={`${name}[]`} value={option} /> {option}
                        </label>
                    ))}
                </span>
            ) : field.type === 'files' ? (
                <input type="file" multiple accept="image/jpeg,image/png,image/webp,image/heic,application/pdf" {...common} name={`${name}[]`} />
            ) : (
                <input type={field.type} step={field.type === 'number' ? 'any' : undefined} {...common} />
            )}
        </Question>
    );
}
