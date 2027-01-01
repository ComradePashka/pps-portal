import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import type { AdminProps, SharedProps } from '../types';

const sections: { title: string; items: [path: string, label: string, everyone?: boolean][] }[] = [
    { title: 'Content', items: [['media', 'Images', true], ['galleries', 'Galleries'], ['pages', 'Pages', true], ['services', 'Services'], ['forms', 'Forms']] },
    { title: 'Customers', items: [['inquiries', 'Requests'], ['contacts', 'Contacts']] },
    { title: 'Shop', items: [['products', 'Products'], ['orders', 'Orders'], ['shop-settings', 'Payment and delivery']] },
    { title: 'Crowdfunding', items: [['goals', 'Goals'], ['donations', 'Donations']] },
    { title: 'Social networks', items: [['posts', 'Posts'], ['channels', 'Accounts']] },
    { title: 'Site', items: [['settings', 'Text and style'], ['team', 'Artists']] },
];

export default function AdminLayout({ title, action, children }: { title: string; action?: ReactNode; children: ReactNode }) {
    const { props, url } = usePage<SharedProps & AdminProps>();
    const { workspace, status, error, errors } = props;
    const [menuOpen, setMenuOpen] = useState(false);
    const base = `/workspace/${workspace.slug}`;
    const current = url.split(/[?#]/)[0];
    // Errors that no field on the page can show.
    const problem = error ?? errors.page ?? errors.status;

    return (
        <div className="min-h-screen bg-stone-50 text-stone-900">
            <Head title={`${title} | ${workspace.name}`} />
            <header className="border-b border-stone-200 bg-white">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-1 px-5 py-4">
                    <Link href={base} className="mr-auto font-semibold">
                        {workspace.name} admin
                    </Link>
                    {workspace.url && (
                        <a href={workspace.url} className="underline">
                            Open the site
                        </a>
                    )}
                    <Link href="/artist" className="underline">
                        My profile
                    </Link>
                    <Link href="/" className="underline">
                        Portal
                    </Link>
                </div>
            </header>
            <div className="mx-auto grid max-w-6xl gap-x-10 gap-y-6 px-5 py-8 md:grid-cols-[11rem_minmax(0,1fr)]">
                <button type="button" onClick={() => setMenuOpen(!menuOpen)} aria-expanded={menuOpen} aria-controls="admin-sections" className="justify-self-start rounded-md border border-stone-400 bg-white px-4 py-2 font-medium md:hidden">
                    {menuOpen ? 'Close menu' : 'Menu'}
                </button>
                <nav id="admin-sections" aria-label="Admin sections" className={`${menuOpen ? 'flex' : 'hidden md:flex'} flex-wrap gap-x-8 gap-y-4 md:flex-col`}>
                    {sections.map((section) => {
                        const items = section.items.filter(([, , everyone]) => workspace.manages || everyone);

                        return (
                            items.length > 0 && (
                                <div key={section.title}>
                                    <p className="mb-1 text-sm text-stone-600">{section.title}</p>
                                    <ul>
                                        {items.map(([path, label]) => {
                                            const active = current === `${base}/${path}` || current.startsWith(`${base}/${path}/`);

                                            return (
                                                <li key={path}>
                                                    <Link href={`${base}/${path}`} onClick={() => setMenuOpen(false)} aria-current={active ? 'page' : undefined} className={`block py-0.5 ${active ? 'font-semibold underline underline-offset-4' : 'hover:underline'}`}>
                                                        {label}
                                                    </Link>
                                                </li>
                                            );
                                        })}
                                    </ul>
                                </div>
                            )
                        );
                    })}
                </nav>
                <main>
                    <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                        <h1 className="text-2xl font-semibold">{title}</h1>
                        {action}
                    </div>
                    {status && (
                        <p role="status" className="mb-5 rounded-md bg-emerald-100 p-3 text-emerald-900">
                            {status}
                        </p>
                    )}
                    {problem && (
                        <p role="alert" className="mb-5 rounded-md bg-red-100 p-3 text-red-900">
                            {problem}
                        </p>
                    )}
                    {children}
                </main>
            </div>
        </div>
    );
}

export function useWorkspace() {
    const { workspace } = usePage<SharedProps & AdminProps>().props;

    return { ...workspace, base: `/workspace/${workspace.slug}` };
}

export function LinkButton({ href, children }: { href: string; children: ReactNode }) {
    return (
        <Link href={href} className="rounded-md bg-stone-900 px-4 py-2 font-medium text-white hover:bg-stone-700">
            {children}
        </Link>
    );
}

/** A titled group of fields or information. */
export function Panel({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="mt-10 first:mt-0">
            <h2 className="mb-4 text-lg font-semibold">{title}</h2>
            {children}
        </section>
    );
}

export function Row({ children }: { children: ReactNode }) {
    return <li className="flex flex-wrap items-center gap-x-5 gap-y-2 py-3">{children}</li>;
}

export function List({ empty, children }: { empty: string; children: ReactNode[] }) {
    return children.length === 0 ? <p>{empty}</p> : <ul className="divide-y divide-stone-200 border-y border-stone-200">{children}</ul>;
}
