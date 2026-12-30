import { Form } from '@inertiajs/react';
import BrandLayout from '../../components/BrandLayout';
import Time from '../../components/Time';
import { price } from '../../money';

type Props = {
    order: {
        id: number;
        token: string;
        status: string;
        shipping_name: string | null;
        shipping_cents: number;
        total_cents: number;
        tracking: string | null;
        items: { name: string; price_cents: number; quantity: number }[];
        events: { label: string; date: string }[];
    };
    payment: { label: string | null; instructions: string | null; online: boolean; inReview: boolean; until: string | null } | null;
};

export default function Order({ order, payment }: Props) {
    return (
        <BrandLayout>
            <div className="max-w-2xl">
                <h1 className="text-4xl font-semibold text-(--accent)">Order {order.id}</h1>
                <p className="mt-3 text-xl">{order.status}</p>
                <p className="mt-1 text-(--muted)">Keep the address of this page to follow your order.</p>

                {payment && (
                    <section className="mt-8 rounded-sm border border-(--accent) p-5">
                        <h2 className="text-xl font-semibold">{payment.inReview ? 'Your payment is being checked' : `Please pay ${price(order.total_cents)}`}</h2>
                        {payment.label && <p className="mt-2">{payment.label}</p>}
                        {payment.instructions && <p className="mt-2 whitespace-pre-line">{payment.instructions}</p>}
                        {!payment.label && <p className="mt-2">We will contact you about payment.</p>}
                        {payment.online && !payment.inReview && (
                            <Form action={`/orders/${order.token}/pay`} method="post" className="mt-4">
                                <button className="rounded-sm bg-(--accent) px-6 py-3 font-semibold text-(--accent-ink)">Pay now</button>
                            </Form>
                        )}
                        {payment.until && !payment.inReview && <p className="mt-3 text-(--muted)">We hold your items until <Time value={payment.until} />.</p>}
                    </section>
                )}

                {order.tracking && <p className="mt-6 text-lg">Tracking: {order.tracking}</p>}

                <ul className="mt-8 divide-y divide-(--line) border-y border-(--line)">
                    {order.items.map((item) => (
                        <li key={item.name} className="flex justify-between gap-4 py-3">
                            <span>
                                {item.quantity} × {item.name}
                            </span>
                            <span>{price(item.price_cents * item.quantity)}</span>
                        </li>
                    ))}
                    {order.shipping_name && (
                        <li className="flex justify-between gap-4 py-3">
                            <span>{order.shipping_name}</span>
                            <span>{price(order.shipping_cents)}</span>
                        </li>
                    )}
                    <li className="flex justify-between gap-4 py-3 text-lg font-semibold">
                        <span>Total</span>
                        <span>{price(order.total_cents)}</span>
                    </li>
                </ul>

                <h2 className="mt-8 mb-2 text-xl font-semibold">History</h2>
                <ul>
                    {order.events.map(({ label, date }) => (
                        <li key={`${label}${date}`}>
                            <Time value={date} dateOnly />: {label}
                        </li>
                    ))}
                </ul>
            </div>
        </BrandLayout>
    );
}
