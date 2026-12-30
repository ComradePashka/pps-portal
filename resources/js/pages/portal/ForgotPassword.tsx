import { Form } from '@inertiajs/react';
import { Button, Field } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';

export default function ForgotPassword() {
    return (
        <PortalLayout title="Reset your password">
            <Form action="/forgot-password" method="post" className="space-y-4">
                {({ errors, processing }) => (
                    <>
                        <Field label="Email" name="email" type="email" autoComplete="username" required error={errors.email} />
                        <Button disabled={processing}>Send reset link</Button>
                    </>
                )}
            </Form>
        </PortalLayout>
    );
}
