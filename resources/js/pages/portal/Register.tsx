import { Form, Link } from '@inertiajs/react';
import { Button, Field } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';
import SocialSignIn from '../../components/SocialSignIn';
import type { Provider } from '../../types';

export default function Register({ providers }: { providers: Provider[] }) {
    return (
        <PortalLayout title="Create an account">
            <Form action="/register" method="post" className="space-y-4" resetOnError={['password', 'password_confirmation']}>
                {({ errors, processing }) => (
                    <>
                        <Field label="Name" name="name" autoComplete="name" required error={errors.name} />
                        <Field label="Email" name="email" type="email" autoComplete="username" required error={errors.email} />
                        <Field label="Password (12 characters or more)" name="password" type="password" autoComplete="new-password" required error={errors.password} />
                        <Field label="Repeat password" name="password_confirmation" type="password" autoComplete="new-password" required />
                        <Button disabled={processing}>Create account</Button>
                    </>
                )}
            </Form>
            <p className="mt-6 text-sm underline">
                <Link href="/login">I already have an account</Link>
            </p>
            <SocialSignIn providers={providers} />
        </PortalLayout>
    );
}
