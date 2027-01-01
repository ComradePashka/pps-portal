import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { PaymentInfo } from '../types';

/** Where to send the money, or a button that opens the payment provider. */
export default function PaymentDetails({ method, payAction }: { method: PaymentInfo | null; payAction: string | null }) {
    const [copied, setCopied] = useState(false);

    if (!method) {
        return <p className="mt-2">We will contact you about payment.</p>;
    }

    return (
        <>
            <p className="mt-2 font-medium">{method.label}</p>
            {method.network && <p className="mt-1">Network: {method.network}</p>}
            {method.account && (
                <p className="mt-2 flex flex-wrap items-center gap-3">
                    <code className="text-lg break-all select-all">{method.account}</code>
                    <button
                        type="button"
                        className="underline"
                        onClick={() => {
                            // Browsers allow this only on secure pages; the text can still be selected.
                            navigator.clipboard?.writeText(method.account!).then(() => setCopied(true));
                        }}
                    >
                        {copied ? 'Copied' : 'Copy'}
                    </button>
                </p>
            )}
            {method.network && <p className="mt-2">Send only on this network. Money sent on another one is lost.</p>}
            {method.instructions && <p className="mt-2 whitespace-pre-line">{method.instructions}</p>}
            {method.qr && <img src={method.qr} alt={`QR code for ${method.label}`} className="mt-4 w-64 max-w-full rounded-sm bg-white p-3" />}
            {method.online && payAction && (
                <Form action={payAction} method="post" className="mt-4">
                    <button className="rounded-sm bg-(--accent) px-6 py-3 font-semibold text-(--accent-ink)">Pay now</button>
                </Form>
            )}
        </>
    );
}
