import { Form } from '@inertiajs/react';
import AdminLayout, { Panel, useWorkspace } from '../../../components/AdminLayout';
import { Button, Checkbox, TextArea } from '../../../components/Fields';
import type { Channel } from './Channels';
import { PostList, type Post } from './Posts';

type Props = {
    item: { type: string; id: number; title: string; url: string; images: string[]; public: boolean };
    channels: Channel[];
    selected: number[];
    posts: Post[];
};

export default function Share({ item, channels, selected, posts }: Props) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title={`Share: ${item.title}`}>
            <p className="mb-4">
                <a href={item.url} className="underline">
                    {item.url}
                </a>
            </p>
            {item.images.length > 0 && (
                <ul className="mb-6 flex flex-wrap gap-2">
                    {item.images.map((url) => (
                        <li key={url}>
                            <img src={url} alt="" loading="lazy" className="h-28 rounded" />
                        </li>
                    ))}
                </ul>
            )}
            {!item.public ? (
                <p>This is not published on the site yet. Publish it first, and then share it.</p>
            ) : channels.length === 0 ? (
                <p>Add a social account first, under Accounts.</p>
            ) : (
                <Form action={`${base}/share/${item.type}/${item.id}`} method="post" className="max-w-xl space-y-5">
                    {({ errors, processing }) => (
                        <>
                            <TextArea label="Text of the post" name="text" rows={5} defaultValue={item.title} help="The link is added for you." error={errors.text} />
                            <fieldset className="space-y-2">
                                <legend className="mb-1 text-sm font-medium">Accounts</legend>
                                {channels.map(({ id, name, label }) => (
                                    <Checkbox key={id} name="channels[]" value={id} defaultChecked={selected.includes(id)} label={`${name} (${label})`} />
                                ))}
                                {errors.channels && <p className="text-sm text-red-700">{errors.channels}</p>}
                            </fieldset>
                            <Button disabled={processing}>Publish</Button>
                        </>
                    )}
                </Form>
            )}
            <Panel title="Already shared">
                <PostList posts={posts} />
            </Panel>
        </AdminLayout>
    );
}
