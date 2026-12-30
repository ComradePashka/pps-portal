import { Link } from '@inertiajs/react';
import type { Pages } from '../types';

export default function Pager({ pages }: { pages: Pages }) {
    if (pages.last <= 1) {
        return null;
    }

    return (
        <nav aria-label="More pages" className="mt-10 flex items-center justify-between gap-4">
            {pages.previous ? <Link href={pages.previous} className="underline">Previous</Link> : <span />}
            <span>
                Page {pages.current} of {pages.last}
            </span>
            {pages.next ? <Link href={pages.next} className="underline">Next</Link> : <span />}
        </nav>
    );
}
