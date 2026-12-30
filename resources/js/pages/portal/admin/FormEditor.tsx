import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout, { useWorkspace } from '../../../components/AdminLayout';
import DeleteButton from '../../../components/DeleteButton';
import { Button, Checkbox, Field, Select, TextArea } from '../../../components/Fields';
import type { FormField } from '../../../types';

type Question = Omit<FormField, 'key'> & { key: string | null };
type Props = { form: { id: number; name: string; intro: string | null; submit_label: string; success_message: string | null; fields: FormField[] } | null };

const types: Record<FormField['type'], string> = {
    text: 'Short text',
    textarea: 'Long text',
    number: 'Number',
    date: 'Date',
    time: 'Time',
    url: 'Link',
    select: 'Choose one',
    checkboxes: 'Choose several',
    checkbox: 'Checkbox to confirm',
    files: 'Pictures or PDF files',
};

export default function FormEditor({ form }: Props) {
    const { base } = useWorkspace();
    const { data, setData, post, put, processing, errors } = useForm({
        name: form?.name ?? '',
        intro: form?.intro ?? '',
        submit_label: form?.submit_label ?? 'Send request',
        success_message: form?.success_message ?? '',
        fields: (form?.fields ?? []) as Question[],
    });
    // Rows need an identity of their own, because new questions have no key yet.
    const [rows, setRows] = useState(() => data.fields.map((_, index) => index));
    const messages = errors as Record<string, string>;

    const change = (index: number, values: Partial<Question>) => setData('fields', data.fields.map((field, i) => (i === index ? { ...field, ...values } : field)));
    const move = <T,>(list: T[], from: number, to: number) => {
        const copy = [...list];
        copy.splice(to, 0, ...copy.splice(from, 1));

        return copy;
    };
    const reorder = (from: number, to: number) => {
        setData('fields', move(data.fields, from, to));
        setRows(move(rows, from, to));
    };

    return (
        <AdminLayout title={form ? form.name : 'New form'} action={form && <DeleteButton action={`${base}/forms/${form.id}`} question={`Delete “${form.name}”? Services that use it will show no form.`} />}>
            <form
                className="space-y-5"
                onSubmit={(event) => {
                    event.preventDefault();
                    if (form) {
                        // Reload the questions, because the server gives new ones their keys.
                        put(`${base}/forms/${form.id}`, { preserveScroll: true, onSuccess: ({ props }) => setData('fields', (props.form as { fields: Question[] }).fields) });
                    } else {
                        post(`${base}/forms`);
                    }
                }}
            >
                <Field label="Form name" name="name" value={data.name} onChange={(event) => setData('name', event.target.value)} required error={messages.name} />
                <TextArea label="Introduction" name="intro" rows={2} value={data.intro} onChange={(event) => setData('intro', event.target.value)} error={messages.intro} />

                <p>Name, email and phone are always asked first.</p>
                <ol className="space-y-5">
                    {data.fields.map((field, index) => (
                        <li key={rows[index]} className="space-y-4 rounded-md border border-stone-300 bg-white p-4">
                            <div className="grid gap-4 sm:grid-cols-[1fr_14rem]">
                                <Field label={`Question ${index + 1}`} name={`fields.${index}.label`} value={field.label} onChange={(event) => change(index, { label: event.target.value })} required error={messages[`fields.${index}.label`]} />
                                <Select label="Answer" name={`fields.${index}.type`} value={field.type} onChange={(event) => change(index, { type: event.target.value as FormField['type'] })}>
                                    {Object.entries(types).map(([value, label]) => (
                                        <option key={value} value={value}>
                                            {label}
                                        </option>
                                    ))}
                                </Select>
                            </div>
                            {(field.type === 'select' || field.type === 'checkboxes') && (
                                <TextArea label="Choices, one per line" name={`fields.${index}.options`} rows={3} value={field.options.join('\n')} onChange={(event) => change(index, { options: event.target.value.split('\n') })} />
                            )}
                            <Field label="Hint" name={`fields.${index}.help`} value={field.help ?? ''} onChange={(event) => change(index, { help: event.target.value })} />
                            <div className="flex flex-wrap items-center gap-5">
                                <Checkbox checked={field.required} onChange={(event) => change(index, { required: event.target.checked })} label="Required" />
                                <span className="ml-auto flex gap-4 underline">
                                    {index > 0 && (
                                        <button type="button" className="underline" onClick={() => reorder(index, index - 1)}>
                                            Move up
                                        </button>
                                    )}
                                    {index < data.fields.length - 1 && (
                                        <button type="button" className="underline" onClick={() => reorder(index, index + 1)}>
                                            Move down
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        className="underline"
                                        onClick={() => {
                                            setData('fields', data.fields.filter((_, i) => i !== index));
                                            setRows(rows.filter((_, i) => i !== index));
                                        }}
                                    >
                                        Remove
                                    </button>
                                </span>
                            </div>
                        </li>
                    ))}
                </ol>
                {messages.fields && <p role="alert" className="text-red-700">{messages.fields}</p>}
                <Button
                    type="button"
                    secondary
                    onClick={() => {
                        setData('fields', [...data.fields, { key: null, type: 'text', label: '', help: null, required: false, options: [] }]);
                        setRows([...rows, Math.max(-1, ...rows) + 1]);
                    }}
                >
                    Add question
                </Button>

                <Field label="Button text" name="submit_label" value={data.submit_label} onChange={(event) => setData('submit_label', event.target.value)} error={messages.submit_label} />
                <TextArea label="Message after sending" name="success_message" rows={2} value={data.success_message} onChange={(event) => setData('success_message', event.target.value)} help="Empty: a standard thank-you message." error={messages.success_message} />
                <Button disabled={processing}>{form ? 'Save form' : 'Create form'}</Button>
            </form>
        </AdminLayout>
    );
}
