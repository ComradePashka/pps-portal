import { Link } from '@inertiajs/react';
import AdminLayout, { LinkButton, useWorkspace } from '../../../components/AdminLayout';

type PageRow = { id: number; title: string; parent_id: number | null; path: string; is_published: boolean; in_menu: boolean; editor: string | null };

export default function Pages({ pages }: { pages: PageRow[] }) {
    const { base, manages } = useWorkspace();
    const ids = new Set(pages.map(({ id }) => id));
    // Each collection is followed by its pages.
    const rows = pages.filter(({ parent_id }) => !parent_id || !ids.has(parent_id)).flatMap((page) => [page, ...pages.filter(({ parent_id }) => parent_id === page.id)]);

    return (
        <AdminLayout title="Pages" action={manages && <LinkButton href={`${base}/pages/create`}>New page</LinkButton>}>
            {rows.length === 0 && <p>{manages ? 'No pages yet. To make a collection, create a page and then create other pages inside it.' : 'No page is assigned to you yet. Your profile page is under My profile.'}</p>}
            <ul className="divide-y divide-stone-200 border-y border-stone-200">
                {rows.map((page) => (
                    <li key={page.id} className={`flex flex-wrap items-center gap-x-5 gap-y-1 py-3 ${page.parent_id && ids.has(page.parent_id) ? 'pl-8' : ''}`}>
                        <Link href={`${base}/pages/${page.id}/edit`} className="font-medium underline">
                            {page.title}
                        </Link>
                        <span className="text-stone-600">{page.path}</span>
                        <span className="ml-auto text-sm text-stone-600">
                            {[page.is_published ? null : 'draft', page.in_menu ? 'in menu' : null, page.editor ? `edited by ${page.editor}` : null].filter(Boolean).join(', ')}
                        </span>
                    </li>
                ))}
            </ul>
        </AdminLayout>
    );
}
