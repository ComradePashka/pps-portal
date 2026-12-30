import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import type { SharedProps } from '../types';

/**
 * A native form post. Use it where the response may redirect to another domain,
 * which an Inertia request cannot follow.
 */
export default function PostForm({
    action,
    method,
    fields = {},
    className,
    children,
}: {
    action: string;
    method?: 'DELETE';
    fields?: Record<string, string>;
    className?: string;
    children: ReactNode;
}) {
    const { csrf } = usePage<SharedProps>().props;

    return (
        <form action={action} method="post" className={className}>
            <input type="hidden" name="_token" value={csrf} />
            {method && <input type="hidden" name="_method" value={method} />}
            {Object.entries(fields).map(([name, value]) => (
                <input key={name} type="hidden" name={name} value={value} />
            ))}
            {children}
        </form>
    );
}
