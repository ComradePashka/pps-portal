import { Link } from '@inertiajs/react';

type Item = { title: string; path: string; cover?: string | null; summary?: string | null };

/** Links to galleries, pages of a collection and services. */
export default function CoverGrid({ items }: { items: Item[] }) {
    return (
        <ul className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {items.map(({ title, path, cover, summary }) => (
                <li key={path}>
                    <Link href={path} className="group block">
                        {cover && <img src={cover} alt="" loading="lazy" className="mb-3 aspect-[4/3] w-full rounded-sm object-cover" />}
                        <span className="text-xl font-semibold underline-offset-4 group-hover:underline">{title}</span>
                        {summary && <span className="mt-1 block text-(--muted)">{summary}</span>}
                    </Link>
                </li>
            ))}
        </ul>
    );
}
