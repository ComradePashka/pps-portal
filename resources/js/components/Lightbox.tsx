import { Link } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import type { Media } from '../types';

/**
 * Shows the pictures of a page one by one. The browser's own dialog keeps the
 * keyboard focus inside and closes with Escape.
 */
export default function Lightbox({ items, index, onMove, onClose }: { items: Media[]; index: number; onMove: (index: number) => void; onClose: () => void }) {
    const dialog = useRef<HTMLDialogElement>(null);
    const touchStart = useRef<number | null>(null);
    const item = items[index];
    const step = (by: number) => onMove((index + by + items.length) % items.length);

    useEffect(() => {
        const page = document.documentElement;
        page.style.overflow = 'hidden';
        dialog.current?.showModal();

        return () => {
            page.style.overflow = '';
        };
    }, []);

    // Load the neighbours early, so moving on feels instant.
    useEffect(() => {
        for (const by of [1, items.length - 1]) {
            new Image().src = items[(index + by) % items.length].full;
        }
    }, [index, items]);

    const control = 'rounded-sm bg-black/70 px-4 py-3 text-white hover:bg-black';

    return (
        <dialog
            ref={dialog}
            aria-label={item.title ?? item.alt}
            onClose={onClose}
            onClick={(event) => event.target === event.currentTarget && dialog.current?.close()}
            onKeyDown={(event) => {
                if (event.key === 'ArrowRight') step(1);
                if (event.key === 'ArrowLeft') step(-1);
            }}
            onTouchStart={(event) => (touchStart.current = event.touches.length === 1 ? event.touches[0].clientX : null)}
            onTouchEnd={(event) => {
                const moved = touchStart.current === null ? 0 : event.changedTouches[0].clientX - touchStart.current;
                if (Math.abs(moved) > 60) step(moved < 0 ? 1 : -1);
            }}
            className="m-0 h-dvh max-h-none w-full max-w-none bg-black text-white"
        >
            <div className="flex h-full flex-col">
                <div className="flex min-h-0 flex-1 items-center justify-center">
                    <img key={item.id} src={item.full} alt={item.alt} className="max-h-full max-w-full object-contain" />
                </div>
                <div className="flex flex-wrap items-center gap-x-5 gap-y-2 px-4 py-3">
                    <p className="min-w-0 flex-1">
                        {item.title ?? item.alt}{' '}
                        <span className="text-white/70">{item.credits.map(({ name, role }) => `${role}: ${name}`).join(', ')}</span>
                    </p>
                    <Link href={item.path} className="underline">
                        Details and link
                    </Link>
                    <span className="text-white/70 tabular-nums">
                        {index + 1} / {items.length}
                    </span>
                </div>
            </div>
            {items.length > 1 && (
                <>
                    <button type="button" onClick={() => step(-1)} aria-label="Previous picture" className={`absolute top-1/2 left-2 -translate-y-1/2 ${control}`}>
                        ←
                    </button>
                    <button type="button" onClick={() => step(1)} aria-label="Next picture" className={`absolute top-1/2 right-2 -translate-y-1/2 ${control}`}>
                        →
                    </button>
                </>
            )}
            <button type="button" onClick={() => dialog.current?.close()} className={`absolute top-2 right-2 ${control}`}>
                Close
            </button>
        </dialog>
    );
}
