import { Link } from '@inertiajs/react';
import BrandLayout from '../../components/BrandLayout';
import GoalProgress from '../../components/GoalProgress';
import type { Goal } from '../../types';

export default function Support({ goals, hasSupporters }: { goals: Goal[]; hasSupporters: boolean }) {
    return (
        <BrandLayout>
            <div className="flex flex-wrap items-baseline justify-between gap-4">
                <h1 className="text-4xl font-semibold text-(--accent)">Support us</h1>
                {hasSupporters && (
                    <Link href="/supporters" className="text-lg underline">
                        Hall of fame
                    </Link>
                )}
            </div>
            {goals.length === 0 && <p className="mt-6 text-lg">There is nothing to collect for right now. Thank you to everyone who helped!</p>}
            <ul className="mt-8 grid gap-10 md:grid-cols-2">
                {goals.map((goal) => (
                    <li key={goal.path}>
                        {goal.cover && <img src={goal.cover} alt="" loading="lazy" className="mb-4 aspect-video w-full rounded-sm object-cover" />}
                        <h2 className="text-2xl font-semibold">
                            <Link href={goal.path} className="underline-offset-4 hover:underline">
                                {goal.title}
                            </Link>
                        </h2>
                        {goal.summary && <p className="mt-2 mb-4 text-(--muted)">{goal.summary}</p>}
                        <GoalProgress collected={goal.collected_cents} target={goal.target_cents} />
                    </li>
                ))}
            </ul>
        </BrandLayout>
    );
}
