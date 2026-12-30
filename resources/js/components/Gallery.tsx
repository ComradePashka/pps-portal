import { Link } from '@inertiajs/react';
import { useState } from 'react';
import type { Media } from '../types';
import Lightbox from './Lightbox';

export default function Gallery({ items }: { items: Media[] }) {
    const [open, setOpen] = useState<number | null>(null);

    return (
        <>
            <ul className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-3">
                {items.map((item, index) => (
                    <li key={item.id}>
                        {/* A real link, so it also works without JavaScript and for search engines. */}
                        <a
                            href={item.path}
                            onClick={(event) => {
                                if (!event.metaKey && !event.ctrlKey && !event.shiftKey) {
                                    event.preventDefault();
                                    setOpen(index);
                                }
                            }}
                        >
                            <img
                                src={item.thumbnail}
                                srcSet={`${item.small} 320w, ${item.thumbnail} 640w`}
                                sizes="(min-width: 64rem) 22rem, 50vw"
                                alt={item.alt}
                                loading="lazy"
                                className="aspect-[4/5] w-full rounded-sm object-cover"
                            />
                        </a>
                        {item.title && <p className="mt-2">{item.title}</p>}
                        <Credits media={item} />
                    </li>
                ))}
            </ul>
            {open !== null && <Lightbox items={items} index={open} onMove={setOpen} onClose={() => setOpen(null)} />}
        </>
    );
}

export function Credits({ media }: { media: Media }) {
    return (
        <p className="mt-1 text-sm text-(--muted)">
            {media.credits.map(({ name, role, slug }, index) => (
                <span key={`${name}-${role}`}>
                    {index > 0 && ', '}
                    {role}:{' '}
                    {slug ? (
                        <Link href={`/artists/${slug}`} className="underline">
                            {name}
                        </Link>
                    ) : (
                        name
                    )}
                </span>
            ))}
        </p>
    );
}
