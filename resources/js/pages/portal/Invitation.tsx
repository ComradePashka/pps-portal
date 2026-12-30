import { Form, Link, usePage } from '@inertiajs/react';
import { Button } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';

type Props = {
    brandName: string;
    email: string;
    agreement: { version: string; text: string[] };
    matches: boolean;
    verified: boolean;
};

export default function Invitation({ brandName, email, agreement, matches, verified }: Props) {
    const { url } = usePage();

    return (
        <PortalLayout title={`Join ${brandName}`}>
            {!matches && <p>This invitation is for {email}. Sign in with that address to accept it.</p>}
            {matches && !verified && (
                <p>
                    Please{' '}
                    <Link href="/email/verify" className="underline">
                        verify your email
                    </Link>{' '}
                    first, then open the invitation again.
                </p>
            )}
            {matches && verified && (
                <Form action={url} method="post" className="space-y-5">
                    {({ errors, processing }) => (
                        <>
                            <p>You can publish your work on the {brandName} site as soon as you join.</p>
                            <ul className="list-disc space-y-2 pl-5">
                                {agreement.text.map((line) => (
                                    <li key={line}>{line}</li>
                                ))}
                            </ul>
                            <input type="hidden" name="version" value={agreement.version} />
                            <label className="flex gap-2">
                                <input type="checkbox" name="agree" required /> I agree
                            </label>
                            {errors.agree && <p className="text-sm text-red-700">{errors.agree}</p>}
                            {errors.version && <p className="text-sm text-red-700">The agreement has changed. Reload the page and read it again.</p>}
                            <Button disabled={processing}>Join {brandName}</Button>
                        </>
                    )}
                </Form>
            )}
        </PortalLayout>
    );
}
