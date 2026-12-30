import { Form, Link } from '@inertiajs/react';
import AdminLayout, { List, Row, useWorkspace } from '../../../components/AdminLayout';
import { Button } from '../../../components/Fields';
import Pager from '../../../components/Pager';
import { readable } from '../../../text';
import type { Pages } from '../../../types';

type ContactRow = { id: number; name: string; email: string | null; phone: string | null; stage: string; inquiries_count: number; orders_count: number };

export default function Contacts({ contacts, pages, filter, stages }: { contacts: ContactRow[]; pages: Pages; filter: { q: string; stage: string }; stages: string[] }) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title="Contacts">
            <Form action={`${base}/contacts`} method="get" className="mb-5 flex flex-wrap gap-3">
                <input type="search" name="q" defaultValue={filter.q} placeholder="Name, email, phone or note" aria-label="Search contacts" className="min-w-0 flex-1 rounded-md border border-stone-400 bg-white px-3 py-2" />
                <select name="stage" defaultValue={filter.stage} aria-label="Stage" className="rounded-md border border-stone-400 bg-white px-3 py-2">
                    <option value="">Leads and customers</option>
                    {stages.map((stage) => (
                        <option key={stage} value={stage}>
                            {readable(stage)}
                        </option>
                    ))}
                </select>
                <Button secondary>Search</Button>
            </Form>
            <List empty="No contacts here. People appear when they send a request or place an order.">
                {contacts.map((contact) => (
                    <Row key={contact.id}>
                        <Link href={`${base}/contacts/${contact.id}`} className="font-medium underline">
                            {contact.name}
                        </Link>
                        <span className="flex-1 text-stone-600">{[contact.email, contact.phone].filter(Boolean).join(', ')}</span>
                        <span className="text-sm text-stone-600">
                            {readable(contact.stage)}, {contact.inquiries_count} requests, {contact.orders_count} orders
                        </span>
                    </Row>
                ))}
            </List>
            <Pager pages={pages} />
        </AdminLayout>
    );
}
