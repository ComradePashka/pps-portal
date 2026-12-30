import { Form } from '@inertiajs/react';
import { Button, Field } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';

export default function ResetPassword({ email, token }: { email: string; token: string }) {
    return (
        <PortalLayout title="Choose a new password">
            <Form action="/reset-password" method="post" className="space-y-4">
                {({ errors, processing }) => (
                    <>
                        <input type="hidden" name="token" value={token} />
                        <Field label="Email" name="email" type="email" autoComplete="username" defaultValue={email} required error={errors.email} />
                        <Field label="New password (12 characters or more)" name="password" type="password" autoComplete="new-password" required error={errors.password} />
                        <Field label="Repeat password" name="password_confirmation" type="password" autoComplete="new-password" required />
                        <Button disabled={processing}>Save password</Button>
                    </>
                )}
            </Form>
        </PortalLayout>
    );
}
