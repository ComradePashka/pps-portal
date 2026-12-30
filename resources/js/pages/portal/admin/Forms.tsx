import { Link } from '@inertiajs/react';
import AdminLayout, { LinkButton, List, Row, useWorkspace } from '../../../components/AdminLayout';

export default function Forms({ forms }: { forms: { id: number; name: string; questions: number }[] }) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title="Forms" action={<LinkButton href={`${base}/forms/create`}>New form</LinkButton>}>
            <p className="mb-5">Every form asks for a name and an email or phone. Add your own questions, then choose the form in a service or page.</p>
            <List empty="No forms yet.">
                {forms.map((form) => (
                    <Row key={form.id}>
                        <Link href={`${base}/forms/${form.id}/edit`} className="flex-1 font-medium underline">
                            {form.name}
                        </Link>
                        <span className="text-sm text-stone-600">{form.questions} own questions</span>
                    </Row>
                ))}
            </List>
        </AdminLayout>
    );
}
