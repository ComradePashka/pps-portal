import { Link } from '@inertiajs/react';
import AdminLayout, { List, Row, useWorkspace } from '../../../components/AdminLayout';
import Pager from '../../../components/Pager';
import Time from '../../../components/Time';
import { readable } from '../../../text';
import type { Pages } from '../../../types';

export type InquirySummary = { id: number; subject: string; name: string; status: string; date: string };

export default function Inquiries({ inquiries, pages, status, statuses }: { inquiries: InquirySummary[]; pages: Pages; status: string; statuses: string[] }) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title="Requests">
            <p className="mb-5 flex flex-wrap gap-4">
                {['', ...statuses].map((value) => (
                    <Link key={value} href={value ? `${base}/inquiries?status=${value}` : `${base}/inquiries`} className={value === status ? 'font-semibold' : 'underline'}>
                        {value ? readable(value) : 'All'}
                    </Link>
                ))}
            </p>
            <InquiryList inquiries={inquiries} />
            <Pager pages={pages} />
        </AdminLayout>
    );
}

export function InquiryList({ inquiries }: { inquiries: InquirySummary[] }) {
    const { base } = useWorkspace();

    return (
        <List empty="No requests here.">
            {inquiries.map((inquiry) => (
                <Row key={inquiry.id}>
                    <Link href={`${base}/inquiries/${inquiry.id}`} className={`flex-1 underline ${inquiry.status === 'new' ? 'font-semibold' : ''}`}>
                        {inquiry.name}: {inquiry.subject}
                    </Link>
                    <span className="text-sm text-stone-600">
                        {readable(inquiry.status)}, <Time value={inquiry.date} />
                    </span>
                </Row>
            ))}
        </List>
    );
}
