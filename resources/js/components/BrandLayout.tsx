import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { SharedProps, SitePage } from '../types';
import PostForm from './PostForm';
import SeoHead from './SeoHead';

export default function BrandLayout({ children }: { children: ReactNode }) {
    const { brand, user, status, error, links, logo, menu, cartCount } = usePage<SharedProps & SitePage>().props;

    return (
        <div data-brand={brand!.slug} className="flex min-h-screen flex-col bg-(--page) text-(--ink)">
            <SeoHead />

            <header className="border-b border-(--line)">
                <nav className="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-5 py-4">
                    <Link href="/" className="mr-auto text-lg font-semibold">
                        {logo ? <img src={logo} alt={brand!.name} className="h-10 w-auto max-w-60 object-contain" /> : brand!.name}
                    </Link>
                    {menu.map(({ label, path }) => (
                        <Link key={path} href={path} className="underline-offset-4 hover:underline">
                            {label}
                        </Link>
                    ))}
                    {cartCount > 0 && (
                        <Link href="/cart" className="font-semibold underline-offset-4 hover:underline">
                            Cart ({cartCount})
                        </Link>
                    )}
                    {user ? <span className="text-(--muted)">{user.name}</span> : <a href="/auth/login">Sign in</a>}
                </nav>
            </header>

            {status && (
                <p role="status" className="border-b border-(--line) px-5 py-3 text-center font-medium">
                    {status}
                </p>
            )}
            {error && (
                <p role="alert" className="border-b border-(--line) px-5 py-3 text-center">
                    {error}
                </p>
            )}

            <main className="mx-auto w-full max-w-6xl flex-1 px-5 py-12">{children}</main>

            {(links.length > 0 || user) && <footer className="border-t border-(--line)">
                <div className="mx-auto flex max-w-6xl flex-wrap gap-x-6 gap-y-3 px-5 py-6 text-(--muted)">
                    {links.map(({ label, url }) => (
                        <a key={url} href={url} rel="noopener" className="underline">
                            {label}
                        </a>
                    ))}
                    {user && (
                        <div className="ml-auto flex gap-6">
                            <PostForm action="/auth/logout">
                                <button className="underline">Sign out</button>
                            </PostForm>
                            <PostForm action="/auth/logout-everywhere">
                                <button className="underline">Sign out everywhere</button>
                            </PostForm>
                        </div>
                    )}
                </div>
            </footer>}
        </div>
    );
}
