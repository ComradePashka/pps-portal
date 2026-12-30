import { Form } from '@inertiajs/react';
import { Button, Field } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';

export default function ConfirmPassword() {
    return (
        <PortalLayout title="Confirm your password">
            <p className="mb-5">Please confirm your password before changing how you sign in.</p>
            <Form action="/user/confirm-password" method="post" className="space-y-4">
                {({ errors, processing }) => (
                    <>
                        <Field label="Password" name="password" type="password" autoComplete="current-password" required error={errors.password} />
                        <Button disabled={processing}>Confirm</Button>
                    </>
                )}
            </Form>
        </PortalLayout>
    );
}
