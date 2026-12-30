import { Link } from '@inertiajs/react';
import AdminLayout, { useWorkspace } from '../../../components/AdminLayout';

type Props = { attention: { inquiries: number; unpaid: number; toSend: number; failedPosts: number } | null };

export default function Overview({ attention }: Props) {
    const { base } = useWorkspace();
    const items = attention && [
        { count: attention.inquiries, text: 'new requests', path: 'inquiries?status=new' },
        { count: attention.toSend, text: 'paid orders to prepare or send', path: 'orders?status=paid' },
        { count: attention.unpaid, text: 'orders waiting for payment', path: 'orders?status=pending' },
        { count: attention.failedPosts, text: 'social posts that failed', path: 'posts' },
    ];

    return (
        <AdminLayout title="Overview">
            {items ? (
                <ul className="divide-y divide-stone-200 border-y border-stone-200 text-lg">
                    {items.map(({ count, text, path }) => (
                        <li key={text}>
                            <Link href={`${base}/${path}`} className="flex gap-3 py-4 hover:underline">
                                <span className={`w-10 text-right tabular-nums ${count > 0 ? 'font-semibold' : 'text-stone-500'}`}>{count}</span> {text}
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <p>
                    Upload and describe your work under{' '}
                    <Link href={`${base}/media`} className="underline">
                        Images
                    </Link>
                    . Your name, contacts and text about you are in{' '}
                    <Link href="/artist" className="underline">
                        My profile
                    </Link>
                    .
                </p>
            )}
        </AdminLayout>
    );
}
