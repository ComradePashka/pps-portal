import { Form } from '@inertiajs/react';
import AdminLayout, { useWorkspace } from '../../../components/AdminLayout';
import DeleteButton from '../../../components/DeleteButton';
import { Button, Checkbox, Field, TextArea } from '../../../components/Fields';
import { CoverField } from '../../../components/ImagePicker';
import RichTextField from '../../../components/RichTextField';
import type { PickedImage } from '../../../types';

type Props = {
    goal: {
        id: number;
        title: string;
        slug: string;
        summary: string | null;
        body: string | null;
        target: string;
        position: number;
        is_published: boolean;
        completed: boolean;
        path: string;
        cover: PickedImage | null;
    } | null;
};

export default function GoalEditor({ goal }: Props) {
    const { base, url } = useWorkspace();

    return (
        <AdminLayout
            title={goal ? goal.title : 'New goal'}
            action={
                goal && (
                    <span className="flex flex-wrap items-center gap-5">
                        {goal.is_published && !goal.completed && (
                            <a href={`${url?.replace(/\/$/, '')}${goal.path}`} className="underline">
                                View
                            </a>
                        )}
                        <DeleteButton action={`${base}/goals/${goal.id}`} question={`Delete “${goal.title}”?`} />
                    </span>
                )
            }
        >
            <Form action={goal ? `${base}/goals/${goal.id}` : `${base}/goals`} method={goal ? 'put' : 'post'} className="space-y-5" options={{ preserveScroll: true }}>
                {({ errors, processing }) => (
                    <>
                        <Field label="What you need" name="title" defaultValue={goal?.title} required error={errors.title} />
                        <Field label="Amount in USD" name="target" inputMode="decimal" defaultValue={goal?.target} required error={errors.target} />
                        <TextArea label="Short summary" name="summary" rows={2} maxLength={500} defaultValue={goal?.summary ?? ''} error={errors.summary} />
                        <RichTextField label="Notes and benefits for supporters" name="body" initial={goal?.body ?? null} error={errors.body} />
                        <CoverField label="Cover image" name="cover_id" initial={goal?.cover ?? null} error={errors.cover_id} />
                        <div className="grid gap-5 sm:grid-cols-2">
                            <Field label="Address" name="slug" defaultValue={goal?.slug ?? ''} help="/support/ followed by this. Empty: made from the name." error={errors.slug} />
                            <Field label="Order" name="position" type="number" min={0} defaultValue={goal?.position ?? 0} help="Small numbers come first." error={errors.position} />
                        </div>
                        <Checkbox name="is_published" value="1" defaultChecked={goal?.is_published ?? true} label="Show on the site" />
                        {goal && <Checkbox name="completed" value="1" defaultChecked={goal.completed} label="Done: the money is used. The goal leaves the site, and its supporters stay in the hall of fame." />}
                        <Button disabled={processing}>{goal ? 'Save goal' : 'Create goal'}</Button>
                    </>
                )}
            </Form>
        </AdminLayout>
    );
}
