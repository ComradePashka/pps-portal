import { Button } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';
import PostForm from '../../components/PostForm';

export default function ConfirmLogout({ client, fields }: { client: string; fields: Record<string, string> }) {
    return (
        <PortalLayout title="Sign out everywhere?">
            <p className="mb-5">{client} asked to sign you out. This ends your session on every site and device.</p>
            <PostForm action="/oauth/logout" fields={fields}>
                <Button>Sign out everywhere</Button>
            </PostForm>
        </PortalLayout>
    );
}
