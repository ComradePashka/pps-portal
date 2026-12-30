import { Button } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';
import PostForm from '../../components/PostForm';

export default function Authorize({ client, scopes, authToken }: { client: string; scopes: string[]; authToken: string }) {
    return (
        <PortalLayout title={`Sign in to ${client}?`}>
            <p>{client} is asking for:</p>
            <ul className="my-4 list-disc pl-5">
                {scopes.map((scope) => (
                    <li key={scope}>{scope}</li>
                ))}
            </ul>
            <div className="flex gap-3">
                <PostForm action="/oauth/authorize" fields={{ auth_token: authToken }}>
                    <Button>Allow</Button>
                </PostForm>
                <PostForm action="/oauth/authorize" method="DELETE" fields={{ auth_token: authToken }}>
                    <Button secondary>Cancel</Button>
                </PostForm>
            </div>
        </PortalLayout>
    );
}
