import { Form } from '@inertiajs/react';
import AdminLayout, { List, Panel, Row, useWorkspace } from '../../../components/AdminLayout';
import { Button, Field } from '../../../components/Fields';

export default function Team({ members, invitations }: { members: { name: string; email: string }[]; invitations: { email: string }[] }) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title="Artists">
            <List empty="No artists yet.">
                {[
                    ...members.map(({ name, email }) => (
                        <Row key={email}>
                            {name} <span className="text-stone-600">{email}</span>
                        </Row>
                    )),
                    ...invitations.map(({ email }) => (
                        <Row key={`invited-${email}`}>
                            <span className="text-stone-600">{email} (invited)</span>
                        </Row>
                    )),
                ]}
            </List>
            <Panel title="Invite an artist">
                <Form action={`${base}/invitations`} method="post" className="max-w-md space-y-4" resetOnSuccess>
                    {({ errors, processing }) => (
                        <>
                            <Field label="Email" name="email" type="email" required error={errors.email} help="They can publish their own images and edit their profile." />
                            <Button disabled={processing}>Send invitation</Button>
                        </>
                    )}
                </Form>
            </Panel>
        </AdminLayout>
    );
}
