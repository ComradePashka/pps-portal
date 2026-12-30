import type { InputHTMLAttributes, ReactNode, SelectHTMLAttributes, TextareaHTMLAttributes } from 'react';

const control = 'w-full rounded-md border border-stone-400 bg-white px-3 py-2 text-stone-900';

type Labelled = { label: string; name: string; error?: string; help?: string };

function Wrapper({ label, name, error, help, children }: Labelled & { children: ReactNode }) {
    return (
        <label className="block">
            <span className="mb-1 block text-sm font-medium">{label}</span>
            {children}
            {help && <span className="mt-1 block text-sm opacity-75">{help}</span>}
            {error && (
                <span id={`${name}-error`} className="mt-1 block text-sm text-red-700">
                    {error}
                </span>
            )}
        </label>
    );
}

const described = (name: string, error?: string) => ({
    name,
    'aria-invalid': error ? true : undefined,
    'aria-describedby': error ? `${name}-error` : undefined,
    className: control,
});

export function Field({ label, error, help, name, ...input }: Labelled & InputHTMLAttributes<HTMLInputElement>) {
    return (
        <Wrapper {...{ label, name, error, help }}>
            <input {...input} {...described(name, error)} />
        </Wrapper>
    );
}

export function TextArea({ label, error, help, name, rows = 4, ...input }: Labelled & TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return (
        <Wrapper {...{ label, name, error, help }}>
            <textarea rows={rows} {...input} {...described(name, error)} />
        </Wrapper>
    );
}

export function Select({ label, error, help, name, children, ...input }: Labelled & SelectHTMLAttributes<HTMLSelectElement>) {
    return (
        <Wrapper {...{ label, name, error, help }}>
            <select {...input} {...described(name, error)}>
                {children}
            </select>
        </Wrapper>
    );
}

export function Checkbox({ label, ...input }: { label: ReactNode } & InputHTMLAttributes<HTMLInputElement>) {
    return (
        <label className="flex items-start gap-2">
            <input type="checkbox" className="mt-1" {...input} />
            <span>{label}</span>
        </label>
    );
}

export function Button({
    children,
    disabled,
    secondary = false,
    type = 'submit',
    onClick,
}: {
    children: ReactNode;
    disabled?: boolean;
    secondary?: boolean;
    type?: 'submit' | 'button';
    onClick?: () => void;
}) {
    const colors = secondary ? 'border border-stone-400 bg-white text-stone-900 hover:bg-stone-100' : 'bg-stone-900 text-white hover:bg-stone-700';

    return (
        <button type={type} disabled={disabled} onClick={onClick} className={`rounded-md px-4 py-2 font-medium disabled:opacity-60 ${colors}`}>
            {children}
        </button>
    );
}
