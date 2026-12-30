import { Form, Link } from '@inertiajs/react';
import AdminLayout, { Panel, useWorkspace } from '../../../components/AdminLayout';
import DeleteButton from '../../../components/DeleteButton';
import { Button, Select, TextArea } from '../../../components/Fields';
import Time from '../../../components/Time';
import { readable } from '../../../text';
import type { InquirySummary } from './Inquiries';

type Answer = { label: string; type: string; value: string | number | boolean | string[] | null };
type Props = {
    inquiry: InquirySummary & { notes: string | null; contact_id: number; sender: { name: string; email: string | null; phone: string | null }; answers: Answer[] };
    statuses: string[];
};

export default function Inquiry({ inquiry, statuses }: Props) {
    const { base } = useWorkspace();
    const { sender } = inquiry;

    const show = ({ type, value }: Answer, index: number) => {
        if (type === 'files') {
            return (value as string[]).length === 0
                ? 'None'
                : (value as string[]).map((name, file) => (
                      <a key={file} href={`${base}/inquiries/${inquiry.id}/files/${index}/${file}`} className="block underline">
                          {name}
                      </a>
                  ));
        }

        return typeof value === 'boolean' ? (value ? 'Yes' : 'No') : Array.isArray(value) ? value.join(', ') : (value ?? 'No answer');
    };

    return (
        <AdminLayout title={inquiry.subject} action={<DeleteButton action={`${base}/inquiries/${inquiry.id}`} question="Delete this request and its files?" />}>
            <dl className="space-y-4">
                <div>
                    <dt className="text-sm text-stone-600">From, <Time value={inquiry.date} /></dt>
                    <dd>
                        <Link href={`${base}/contacts/${inquiry.contact_id}`} className="font-medium underline">
                            {sender.name}
                        </Link>
                        {sender.email && (
                            <a href={`mailto:${sender.email}`} className="ml-4 underline">
                                {sender.email}
                            </a>
                        )}
                        {sender.phone && <span className="ml-4">{sender.phone}</span>}
                    </dd>
                </div>
                {inquiry.answers.map((answer, index) => (
                    <div key={index}>
                        <dt className="text-sm text-stone-600">{answer.label}</dt>
                        <dd className="whitespace-pre-line">{show(answer, index)}</dd>
                    </div>
                ))}
            </dl>
            <Panel title="Your work on it">
                <Form action={`${base}/inquiries/${inquiry.id}`} method="put" className="max-w-xl space-y-4">
                    {({ errors, processing }) => (
                        <>
                            <Select label="Status" name="status" defaultValue={inquiry.status} error={errors.status}>
                                {statuses.map((value) => (
                                    <option key={value} value={value}>
                                        {readable(value)}
                                    </option>
                                ))}
                            </Select>
                            <TextArea label="Private notes" name="notes" defaultValue={inquiry.notes ?? ''} error={errors.notes} />
                            <Button disabled={processing}>Save</Button>
                        </>
                    )}
                </Form>
            </Panel>
        </AdminLayout>
    );
}
