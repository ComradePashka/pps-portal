import { Form } from '@inertiajs/react';
import { Button } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';

export default function VerifyEmail() {
    return (
        <PortalLayout title="Verify your email">
            <p className="mb-5">Open the link we emailed you. If it has not arrived, we can send another.</p>
            <Form action="/email/verification-notification" method="post">
                {({ processing }) => <Button disabled={processing}>Send again</Button>}
            </Form>
        </PortalLayout>
    );
}
