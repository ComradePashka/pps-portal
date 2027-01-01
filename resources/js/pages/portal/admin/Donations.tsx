import { Form } from '@inertiajs/react';
import AdminLayout, { List, useWorkspace } from '../../../components/AdminLayout';
import DeleteButton from '../../../components/DeleteButton';
import { Button, Field } from '../../../components/Fields';
import Pager from '../../../components/Pager';
import Time from '../../../components/Time';
import { price } from '../../../money';
import type { Pages } from '../../../types';

type Donation = {
    id: number;
    name: string;
    email: string;
    message: string | null;
    is_public: boolean;
    is_hidden: boolean;
    goal: string;
    method: string | null;
    online: boolean;
    amount_cents: number;
    amount: string;
    status: 'pending' | 'review' | 'paid' | 'refunded';
    date: string;
};

const states = { pending: 'waiting for money', review: 'being checked by the provider', paid: 'received', refunded: 'returned' };

export default function Donations({ donations, pages }: { donations: Donation[]; pages: Pages }) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title="Donations">
            <List empty="No donations yet.">
                {donations.map((donation) => {
                    const path = `${base}/donations/${donation.id}`;

                    return (
                        <li key={donation.id} className="py-5">
                            <p className="flex flex-wrap justify-between gap-x-5">
                                <span className="font-medium">
                                    {donation.name}, {price(donation.amount_cents)} for {donation.goal}
                                </span>
                                <span>{states[donation.status]}</span>
                            </p>
                            <p className="text-sm text-stone-600">
                                <a href={`mailto:${donation.email}`} className="underline">
                                    {donation.email}
                                </a>
                                , {donation.method ?? 'payment to be agreed'}, <Time value={donation.date} />
                            </p>
                            {donation.message && <p className="mt-2 break-words whitespace-pre-line">{donation.message}</p>}
                            <div className="mt-3 flex flex-wrap items-end gap-3">
                                {donation.status === 'pending' && (
                                    <Form action={`${path}/confirm`} method="post" className="flex flex-wrap items-end gap-3" options={{ preserveScroll: true }}>
                                        {({ errors, processing }) => (
                                            <>
                                                <Field label="Amount that arrived, in USD" name="amount" inputMode="decimal" defaultValue={donation.amount} required error={errors.amount ?? errors.donation} />
                                                <Button disabled={processing}>Money arrived</Button>
                                            </>
                                        )}
                                    </Form>
                                )}
                                {donation.online && (donation.status === 'pending' || donation.status === 'review') && (
                                    <Form action={`${path}/check`} method="post" options={{ preserveScroll: true }}>
                                        <Button secondary>Ask the provider</Button>
                                    </Form>
                                )}
                                {donation.status === 'pending' && <DeleteButton action={path} question={`Delete the donation of ${donation.name}?`} />}
                                {donation.status === 'paid' && (
                                    <Form
                                        action={`${path}/refund`}
                                        method="post"
                                        options={{ preserveScroll: true }}
                                        onBefore={() => confirm(donation.online ? `Send ${price(donation.amount_cents)} back to ${donation.name}?` : `Record that you returned ${price(donation.amount_cents)} to ${donation.name}? You send the money yourself.`)}
                                    >
                                        <Button secondary>Return the money</Button>
                                    </Form>
                                )}
                                {donation.is_public && donation.status === 'paid' && (
                                    <Form action={path} method="put" options={{ preserveScroll: true }}>
                                        <input type="hidden" name="is_hidden" value={donation.is_hidden ? '0' : '1'} />
                                        <Button secondary>{donation.is_hidden ? 'Show in the hall of fame' : 'Hide from the hall of fame'}</Button>
                                    </Form>
                                )}
                            </div>
                        </li>
                    );
                })}
            </List>
            <Pager pages={pages} />
        </AdminLayout>
    );
}
