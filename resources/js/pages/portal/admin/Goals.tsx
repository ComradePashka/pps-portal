import { Link } from '@inertiajs/react';
import AdminLayout, { LinkButton, List, Row, useWorkspace } from '../../../components/AdminLayout';
import { price } from '../../../money';

type Goal = { id: number; title: string; target_cents: number; collected_cents: number; is_published: boolean; completed: boolean };

export default function Goals({ goals }: { goals: Goal[] }) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title="Funding goals" action={<LinkButton href={`${base}/goals/create`}>New goal</LinkButton>}>
            <List empty="No goals yet. Add something you need money for, such as a tool or a trip.">
                {goals.map((goal) => (
                    <Row key={goal.id}>
                        <Link href={`${base}/goals/${goal.id}/edit`} className="flex-1 font-medium underline">
                            {goal.title}
                        </Link>
                        <span className="text-sm text-stone-600">{goal.completed ? 'done' : !goal.is_published ? 'hidden' : goal.collected_cents >= goal.target_cents ? 'collected' : 'open'}</span>
                        <span className="tabular-nums">
                            {price(goal.collected_cents)} of {price(goal.target_cents)}
                        </span>
                    </Row>
                ))}
            </List>
        </AdminLayout>
    );
}
