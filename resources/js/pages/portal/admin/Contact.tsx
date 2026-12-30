import { Form, Link } from '@inertiajs/react';
import AdminLayout, { List, Panel, Row, useWorkspace } from '../../../components/AdminLayout';
import { Button, Field, Select, TextArea } from '../../../components/Fields';
import Time from '../../../components/Time';
import { price } from '../../../money';
import { readable } from '../../../text';
import { InquiryList, type InquirySummary } from './Inquiries';

type Props = {
    contact: { id: number; name: string; email: string | null; phone: string | null; stage: string; notes: string | null };
    inquiries: InquirySummary[];
    orders: { id: number; total_cents: number; status: string; date: string }[];
    stages: string[];
};

export default function Contact({ contact, inquiries, orders, stages }: Props) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title={contact.name}>
            <Form action={`${base}/contacts/${contact.id}`} method="put" className="max-w-xl space-y-4">
                {({ errors, processing }) => (
                    <>
                        <Field label="Name" name="name" defaultValue={contact.name} required error={errors.name} />
                        <Field label="Email" name="email" type="email" defaultValue={contact.email ?? ''} error={errors.email} />
                        <Field label="Phone or messenger" name="phone" defaultValue={contact.phone ?? ''} error={errors.phone} />
                        <Select label="Stage" name="stage" defaultValue={contact.stage} help="A lead becomes a customer when an order is paid. You can also change it here." error={errors.stage}>
                            {stages.map((stage) => (
                                <option key={stage} value={stage}>
                                    {readable(stage)}
                                </option>
                            ))}
                        </Select>
                        <TextArea label="Private notes" name="notes" defaultValue={contact.notes ?? ''} error={errors.notes} />
                        <Button disabled={processing}>Save contact</Button>
                    </>
                )}
            </Form>
            <Panel title="Requests">
                <InquiryList inquiries={inquiries} />
            </Panel>
            <Panel title="Orders">
                <List empty="No orders.">
                    {orders.map((order) => (
                        <Row key={order.id}>
                            <Link href={`${base}/orders/${order.id}`} className="flex-1 underline">
                                Order {order.id}, {price(order.total_cents)}
                            </Link>
                            <span className="text-sm text-stone-600">
                                {order.status}, <Time value={order.date} dateOnly />
                            </span>
                        </Row>
                    ))}
                </List>
            </Panel>
        </AdminLayout>
    );
}
