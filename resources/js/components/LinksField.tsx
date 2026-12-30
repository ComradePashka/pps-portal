import { useState } from 'react';
import type { BrandLink } from '../types';
import { Button, Field } from './Fields';

/** An editable list of named links, such as contacts and social profiles. */
export default function LinksField({ label, initial, errors }: { label: string; initial: BrandLink[]; errors: Record<string, string> }) {
    const [rows, setRows] = useState(() => initial.map((link, id) => ({ ...link, id })));

    return (
        <fieldset className="space-y-3">
            <legend className="mb-1 text-sm font-medium">{label}</legend>
            {rows.map(({ id, label, url }, index) => (
                <div key={id} className="flex flex-wrap items-end gap-3">
                    <Field label="Name" name={`links[${index}][label]`} defaultValue={label} required error={errors[`links.${index}.label`]} />
                    <div className="min-w-48 flex-1">
                        <Field label="Address" name={`links[${index}][url]`} defaultValue={url} required placeholder="https:// or mailto:" error={errors[`links.${index}.url`]} />
                    </div>
                    <button type="button" className="py-2 underline" onClick={() => setRows(rows.filter((row) => row.id !== id))}>
                        Remove
                    </button>
                </div>
            ))}
            <Button type="button" secondary onClick={() => setRows([...rows, { id: Date.now(), label: '', url: '' }])}>
                Add link
            </Button>
        </fieldset>
    );
}
