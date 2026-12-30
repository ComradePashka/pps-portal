import { Form, usePoll } from '@inertiajs/react';
import AdminLayout, { List, Row, useWorkspace } from '../../../components/AdminLayout';
import { Button } from '../../../components/Fields';
import Pager from '../../../components/Pager';
import Time from '../../../components/Time';
import { readable } from '../../../text';
import type { Pages } from '../../../types';

export type Post = { id: number; title: string; channel_name: string; status: string; error: string | null; external_url: string | null; attempts: number; date: string; canRetry: boolean };

export default function Posts({ posts, pages }: { posts: Post[]; pages: Pages }) {
    usePoll(5000, { only: ['posts'] });

    return (
        <AdminLayout title="Social posts">
            <p className="mb-5">To share something, open an image, gallery, page, service or product and choose Share.</p>
            <PostList posts={posts} />
            <Pager pages={pages} />
        </AdminLayout>
    );
}

export function PostList({ posts }: { posts: Post[] }) {
    const { base } = useWorkspace();

    return (
        <List empty="Nothing shared yet.">
            {posts.map((post) => (
                <Row key={post.id}>
                    <span className="min-w-48 flex-1">
                        <span className="font-medium">{post.title}</span> <span className="text-stone-600">to {post.channel_name}</span>
                        {post.error && <span className="block text-red-700">{post.error}</span>}
                    </span>
                    {post.external_url && (
                        <a href={post.external_url} className="underline">
                            Open
                        </a>
                    )}
                    <span className="text-sm text-stone-600">
                        {readable(post.status)}, <Time value={post.date} />
                    </span>
                    {post.canRetry && (
                        <Form action={`${base}/posts/${post.id}/retry`} method="post" options={{ preserveScroll: true }}>
                            <Button secondary>Post again</Button>
                        </Form>
                    )}
                </Row>
            ))}
        </List>
    );
}
