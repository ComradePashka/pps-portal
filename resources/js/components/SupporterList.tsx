import type { Supporter } from '../types';
import Time from './Time';

export default function SupporterList({ supporters }: { supporters: Supporter[] }) {
    return (
        <ul className="grid gap-x-10 gap-y-8 sm:grid-cols-2">
            {supporters.map((supporter, index) => (
                <li key={index} className="border-t border-(--line) pt-4">
                    <p className="text-xl font-semibold">{supporter.name}</p>
                    {supporter.message && <p className="mt-2 break-words whitespace-pre-line">{supporter.message}</p>}
                    <p className="mt-2 text-sm text-(--muted)">
                        {supporter.goal}, <Time value={supporter.date} dateOnly />
                    </p>
                </li>
            ))}
        </ul>
    );
}
