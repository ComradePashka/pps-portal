import { Link } from '@inertiajs/react';
import AdminLayout, { List, Row, useWorkspace } from '../../../components/AdminLayout';
import Pager from '../../../components/Pager';
import Time from '../../../components/Time';
import { price } from '../../../money';
import type { Option, Pages } from '../../../types';

type Props = { orders: { id: number; name: string; total_cents: number; status: string; date: string }[]; pages: Pages; status: string; statuses: Option[] };

export default function Orders({ orders, pages, status, statuses }: Props) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title="Orders">
            <p className="mb-5 flex flex-wrap gap-4">
                {[{ value: '', label: 'All' }, ...statuses].map(({ value, label }) => (
                    <Link key={value} href={value ? `${base}/orders?status=${value}` : `${base}/orders`} className={value === status ? 'font-semibold' : 'underline'}>
                        {label}
                    </Link>
                ))}
            </p>
            <List empty="No orders here.">
                {orders.map((order) => (
                    <Row key={order.id}>
                        <Link href={`${base}/orders/${order.id}`} className="flex-1 underline">
                            Order {order.id}, {order.name}
                        </Link>
                        <span>{price(order.total_cents)}</span>
                        <span className="text-sm text-stone-600">
                            {order.status}, <Time value={order.date} />
                        </span>
                    </Row>
                ))}
            </List>
            <Pager pages={pages} />
        </AdminLayout>
    );
}
