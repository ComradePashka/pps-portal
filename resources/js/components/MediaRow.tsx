import type { ReactNode } from 'react';
import type { Media } from '../types';

export default function MediaRow({ media, children }: { media: Media; children?: ReactNode }) {
    return (
        <li className="flex items-center gap-4 py-3">
            <img src={media.small} alt="" className="size-20 rounded object-cover" loading="lazy" />
            <div className="min-w-0 flex-1">
                <p>{media.title ?? media.alt}</p>
                <p className="text-sm text-stone-600">{media.credits.map(({ name, role }) => `${name} (${role})`).join(', ')}</p>
            </div>
            {children}
        </li>
    );
}
