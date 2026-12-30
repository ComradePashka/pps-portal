import { Link } from '@inertiajs/react';
import type { Tag } from '../types';

type Props = { path: string; filter: { q: string; tag: string; category?: string }; tags: Tag[]; categories?: Tag[]; placeholder: string };

/**
 * Search and tags for a Brand page. A plain GET form, so results have an address.
 */
export default function Filter({ path, filter, tags, categories = [], placeholder }: Props) {
    const href = (change: Partial<Props['filter']>) => {
        const query = new URLSearchParams(Object.entries({ ...filter, ...change }).filter((entry): entry is [string, string] => Boolean(entry[1])));

        return query.size > 0 ? `${path}?${query}` : path;
    };
    const chip = (active: boolean) => `rounded-sm border px-3 py-1 ${active ? 'border-(--accent) bg-(--accent) text-(--accent-ink)' : 'border-(--line)'}`;

    return (
        <div className="mb-8 space-y-4">
            <form action={path} className="flex max-w-xl gap-3">
                {filter.tag && <input type="hidden" name="tag" value={filter.tag} />}
                {filter.category && <input type="hidden" name="category" value={filter.category} />}
                <input type="search" name="q" defaultValue={filter.q} placeholder={placeholder} aria-label={placeholder} className="min-w-0 flex-1 rounded-sm border border-(--line) bg-transparent px-3 py-2" />
                <button className="rounded-sm border border-(--line) px-4 py-2">Search</button>
            </form>
            {[
                { key: 'category' as const, options: categories },
                { key: 'tag' as const, options: tags },
            ].map(
                ({ key, options }) =>
                    options.length > 0 && (
                        <ul key={key} className="flex flex-wrap gap-2 text-sm">
                            {options.map(({ name, slug }) => (
                                <li key={slug}>
                                    <Link href={href({ [key]: filter[key] === slug ? '' : slug })} aria-current={filter[key] === slug ? 'true' : undefined} className={`block ${chip(filter[key] === slug)}`}>
                                        {name}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    ),
            )}
        </div>
    );
}
