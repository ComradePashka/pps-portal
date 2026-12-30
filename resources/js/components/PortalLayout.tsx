import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { SharedProps } from '../types';

export default function PortalLayout({ title, wide = false, children }: { title: string; wide?: boolean; children: ReactNode }) {
    const { status, error, errors } = usePage<SharedProps>().props;
    const problem = error ?? errors.social;

    return (
        <div className="min-h-screen bg-stone-50 text-stone-900">
            <Head title={title} />
            <header className="border-b border-stone-200 bg-white">
                <div className="mx-auto max-w-3xl px-5 py-4">
                    <a href="/" className="font-semibold">
                        pps-portal
                    </a>
                </div>
            </header>
            <main className={`mx-auto px-5 py-10 ${wide ? 'max-w-3xl' : 'max-w-md'}`}>
                <h1 className="mb-6 text-2xl font-semibold">{title}</h1>
                {status && <p className="mb-5 rounded-md bg-emerald-100 p-3 text-emerald-900">{status}</p>}
                {problem && (
                    <p role="alert" className="mb-5 rounded-md bg-red-100 p-3 text-red-900">
                        {problem}
                    </p>
                )}
                {children}
            </main>
        </div>
    );
}
