import { Form, Link } from '@inertiajs/react';
import { Button, Field } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';
import SocialSignIn from '../../components/SocialSignIn';
import type { Provider } from '../../types';

export default function Login({ providers }: { providers: Provider[] }) {
    return (
        <PortalLayout title="Sign in">
            <Form action="/login" method="post" className="space-y-4" resetOnError={['password']}>
                {({ errors, processing }) => (
                    <>
                        <Field label="Email" name="email" type="email" autoComplete="username" required error={errors.email} />
                        <Field label="Password" name="password" type="password" autoComplete="current-password" required error={errors.password} />
                        <label className="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="remember" /> Keep me signed in on this device
                        </label>
                        <Button disabled={processing}>Sign in</Button>
                    </>
                )}
            </Form>
            <p className="mt-6 flex justify-between text-sm underline">
                <Link href="/forgot-password">Forgot password?</Link>
                <Link href="/register">Create an account</Link>
            </p>
            <SocialSignIn providers={providers} />
        </PortalLayout>
    );
}
