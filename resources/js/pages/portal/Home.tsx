import { Link, usePage } from '@inertiajs/react';
import { Button } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';
import PostForm from '../../components/PostForm';
import type { Provider, SharedProps } from '../../types';

type Project = { name: string; tagline: string | null; url: string };
type Account = { email: string; verified: boolean; hasPassword: boolean; providers: (Provider & { connected: boolean })[] };

export default function Home({ projects, workspaces, managesOrganizations, account }: { projects: Project[]; workspaces: { name: string; slug: string }[]; managesOrganizations: boolean; account: Account | null }) {
    const { user } = usePage<SharedProps>().props;

    return (
        <PortalLayout title={user ? `Hello, ${user.name}` : 'One account for every project'} wide>
            {!account && (
                <p className="flex gap-5 underline">
                    <Link href="/login">Sign in</Link>
                    <Link href="/register">Create an account</Link>
                </p>
            )}

            <section className="mt-10">
                <h2 className="mb-3 text-lg font-semibold">Projects</h2>
                {projects.length === 0 && <p>No project sites are connected yet.</p>}
                <ul className="divide-y divide-stone-200 border-y border-stone-200">
                    {projects.map((project) => (
                        <li key={project.url} className="py-4">
                            <a href={project.url} className="font-medium underline">
                                {project.name}
                            </a>
                            {project.tagline && <p className="text-stone-700">{project.tagline}</p>}
                        </li>
                    ))}
                </ul>
            </section>

            {account && (
                <section className="mt-10">
                    <h2 className="mb-3 text-lg font-semibold">Your work</h2>
                    <ul className="space-y-2 underline">
                        {workspaces.map(({ name, slug }) => (
                            <li key={slug}>
                                <Link href={`/workspace/${slug}`}>{name} admin panel</Link>
                            </li>
                        ))}
                        {managesOrganizations && (
                            <li>
                                <Link href="/organizations">Organizations, Brands and domains</Link>
                            </li>
                        )}
                        <li>
                            <Link href="/artist">Artist profile and contributions</Link>
                        </li>
                    </ul>
                </section>
            )}

            {account && (
                <section className="mt-10 space-y-5">
                    <h2 className="text-lg font-semibold">Your account</h2>
                    <p>
                        {account.email}{' '}
                        {!account.verified && (
                            <Link href="/email/verify" className="underline">
                                Verify this address
                            </Link>
                        )}
                    </p>
                    {!account.hasPassword && <p>You have no password yet. Sign out and use “Forgot password?” to set one.</p>}
                    {account.providers.map(({ name, label, connected }) => (
                        <PostForm key={name} action={`/auth/social/${name}/link`} method={connected ? 'DELETE' : undefined}>
                            <Button secondary>
                                {connected ? 'Disconnect' : 'Connect'} {label}
                            </Button>
                        </PostForm>
                    ))}
                    <div className="flex flex-wrap gap-3">
                        <PostForm action="/logout">
                            <Button secondary>Sign out of the portal</Button>
                        </PostForm>
                        <PostForm action="/oauth/logout">
                            <Button>Sign out everywhere</Button>
                        </PostForm>
                    </div>
                </section>
            )}
        </PortalLayout>
    );
}
