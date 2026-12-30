import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout, { Panel, useWorkspace } from '../../../components/AdminLayout';
import { Button, Checkbox, Field, Select, TextArea } from '../../../components/Fields';
import Time from '../../../components/Time';
import { price } from '../../../money';
import type { Option } from '../../../types';

type Props = {
    order: {
        id: number;
        name: string;
        email: string;
        phone: string | null;
        address: string | null;
        note: string | null;
        shipping_name: string | null;
        shipping_cents: number;
        total_cents: number;
        tracking: string | null;
        contact_id: number | null;
        status: string;
        url: string;
        until: string | null;
        items: { name: string; sku: string; price_cents: number; quantity: number }[];
        events: { label: string; note: string | null; date: string }[];
        payment: { provider: string; status: string; reference: string | null; label: string | null } | null;
    };
    next: Option[];
};

export default function Order({ order, next }: Props) {
    const { base } = useWorkspace();
    const online = order.payment !== null && order.payment.provider !== 'manual';

    return (
        <AdminLayout title={`Order ${order.id}: ${order.status}`} action={<a href={order.url} className="underline">Customer's view</a>}>
            <div className="grid gap-8 sm:grid-cols-2">
                <div>
                    {order.contact_id ? (
                        <Link href={`${base}/contacts/${order.contact_id}`} className="font-medium underline">
                            {order.name}
                        </Link>
                    ) : (
                        order.name
                    )}
                    <p>
                        <a href={`mailto:${order.email}`} className="underline">
                            {order.email}
                        </a>
                    </p>
                    {order.phone && <p>{order.phone}</p>}
                    {order.address && <p className="mt-2 whitespace-pre-line">{order.address}</p>}
                    {order.note && <p className="mt-2 whitespace-pre-line">Note: {order.note}</p>}
                </div>
                <div>
                    <p>Payment: {order.payment?.label ?? 'to be agreed'}</p>
                    {order.payment?.reference && <p className="text-sm text-stone-600">Reference {order.payment.reference}</p>}
                    {order.tracking && <p>Tracking: {order.tracking}</p>}
                    {order.until && <p>Cancelled automatically if unpaid by <Time value={order.until} />.</p>}
                </div>
            </div>
            <ul className="mt-6 divide-y divide-stone-200 border-y border-stone-200">
                {order.items.map((item) => (
                    <li key={item.sku} className="flex justify-between gap-4 py-2">
                        <span>
                            {item.quantity} × {item.name} <span className="text-stone-600">{item.sku}</span>
                        </span>
                        {price(item.price_cents * item.quantity)}
                    </li>
                ))}
                {order.shipping_name && (
                    <li className="flex justify-between gap-4 py-2">
                        <span>{order.shipping_name}</span> {price(order.shipping_cents)}
                    </li>
                )}
                <li className="flex justify-between gap-4 py-2 font-semibold">
                    <span>Total</span> {price(order.total_cents)}
                </li>
            </ul>

            {next.length > 0 && (
                <Panel title="Next step">
                    {next.some(({ value }) => value === 'paid') && online && (
                        <Form action={`${base}/orders/${order.id}/check-payment`} method="post" className="mb-5">
                            <Button secondary>Check the payment with the provider</Button>
                        </Form>
                    )}
                    <NextStep key={order.status} next={next} action={`${base}/orders/${order.id}`} online={online} />
                </Panel>
            )}

            <Panel title="History">
                <ul>
                    {order.events.map((event, index) => (
                        <li key={index}>
                            <Time value={event.date} />: {event.label}
                            {event.note && <span className="text-stone-600"> ({event.note})</span>}
                        </li>
                    ))}
                </ul>
            </Panel>
        </AdminLayout>
    );
}

function NextStep({ next, action, online }: { next: Option[]; action: string; online: boolean }) {
    const [status, setStatus] = useState(next[0].value);
    const label = next.find(({ value }) => value === status)?.label;
    const serious = status === 'refunded' || status === 'cancelled';

    return (
        <Form action={action} method="put" className="max-w-xl space-y-4" onBefore={() => !serious || confirm(`Set this order to “${label}”?`)}>
            {({ errors, processing }) => (
                <>
                    <Select label="Change to" name="status" value={status} onChange={(event) => setStatus(event.target.value)} error={errors.status}>
                        {next.map(({ value, label }) => (
                            <option key={value} value={value}>
                                {label}
                            </option>
                        ))}
                    </Select>
                    {status === 'paid' && <p>Do this only when the money has arrived.</p>}
                    {status === 'refunded' && (
                        <>
                            <p>{online ? 'The full amount is sent back through the payment provider.' : 'Send the money back yourself. This only records it.'}</p>
                            <Checkbox name="restock" value="1" label="Put the items back in stock" />
                        </>
                    )}
                    {status === 'cancelled' && <p>The items go back in stock.</p>}
                    {status === 'shipped' && <Field label="Tracking number or link" name="tracking" error={errors.tracking} />}
                    <TextArea label="Private note" name="note" rows={2} maxLength={500} error={errors.note} />
                    <Button disabled={processing}>Update order</Button>
                </>
            )}
        </Form>
    );
}
