import type { ReactNode } from 'react';

/** Form controls in the colours of the Brand. */
export const control = 'w-full rounded-sm border border-(--line) bg-transparent px-3 py-2';

export default function BrandInput({ label, error, children }: { label: string; error?: string; children: ReactNode }) {
    return (
        <label className="block">
            <span className="mb-1 block font-medium">{label}</span>
            {children}
            {error && (
                <span role="alert" className="mt-1 block font-medium">
                    {error}
                </span>
            )}
        </label>
    );
}

export function PaymentChoice({ methods, error }: { methods: { id: number; label: string }[]; error?: string }) {
    if (methods.length === 0) {
        return <p>We will contact you about payment.</p>;
    }

    return (
        <fieldset>
            <legend className="mb-1 font-medium">Payment</legend>
            {methods.map(({ id, label }, index) => (
                <label key={id} className="flex items-center gap-2 py-1">
                    <input type="radio" name="payment" value={id} defaultChecked={index === 0} /> {label}
                </label>
            ))}
            {error && <p role="alert">{error}</p>}
        </fieldset>
    );
}
