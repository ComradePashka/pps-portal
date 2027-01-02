import { Form, Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import DeleteButton from '../../components/DeleteButton';
import { Button, Field, TextArea } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';
import type { SharedProps } from '../../types';

type Brand = {
    name: string;
    slug: string;
    orders_count: number;
    contacts_count: number;
    donations_count: number;
    canOpen: boolean;
    domains: { id: number; host: string; is_primary: boolean; url: string }[];
    apps: { id: string; name: string; redirects: string[] }[];
};

type Props = {
    organization: { name: string; slug: string };
    owners: { id: number; name: string; email: string }[];
    brands: Brand[];
    issuer: string;
    canDelete: boolean;
};

export default function Organization({ organization, owners, brands, issuer, canDelete }: Props) {
    const base = `/organizations/${organization.slug}`;
    const { errors } = usePage<SharedProps>().props;

    return (
        <PortalLayout title={organization.name} wide>
            {errors.page && (
                <p role="alert" className="mb-5 rounded-md bg-red-100 p-3 text-red-900">
                    {errors.page}
                </p>
            )}
            <p>
                <Link href="/organizations" className="underline">
                    All organizations
                </Link>
            </p>

            {brands.map((brand) => (
                <BrandSection key={brand.slug} brand={brand} base={`${base}/brands/${brand.slug}`} issuer={issuer} />
            ))}

            <Section title="New Brand">
                <Form action={`${base}/brands`} method="post" className="max-w-md space-y-4" resetOnSuccess options={{ preserveScroll: true }}>
                    {({ errors, processing }) => (
                        <>
                            <Field label="Name" name="name" required error={errors.name ?? errors.slug} />
                            <Field label="Domain" name="host" required help="Such as www.example.com. You can add more later." error={errors.host} />
                            <Button disabled={processing}>Create Brand</Button>
                        </>
                    )}
                </Form>
            </Section>

            <Section title="Owners">
                <p className="mb-3">Owners manage every Brand here, including orders and contacts.</p>
                <ul className="mb-5 divide-y divide-stone-200 border-y border-stone-200">
                    {owners.map((owner) => (
                        <li key={owner.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                            <span>
                                {owner.name}, {owner.email}
                            </span>
                            {owners.length > 1 && (
                                <DeleteButton action={`${base}/owners/${owner.id}`} question={`Remove ${owner.name} as an owner?`}>
                                    Remove
                                </DeleteButton>
                            )}
                        </li>
                    ))}
                </ul>
                <Form action={`${base}/owners`} method="post" className="max-w-md space-y-4" resetOnSuccess options={{ preserveScroll: true }}>
                    {({ errors, processing }) => (
                        <>
                            <Field label="Email of a new owner" name="email" type="email" required error={errors.email} />
                            <Button disabled={processing}>Add owner</Button>
                        </>
                    )}
                </Form>
            </Section>

            <Section title="Name">
                <Form action={base} method="put" className="max-w-md space-y-4">
                    {({ errors, processing }) => (
                        <>
                            <Field label="Organization name" name="name" defaultValue={organization.name} required error={errors.name} />
                            <Button disabled={processing}>Save</Button>
                        </>
                    )}
                </Form>
            </Section>

            {canDelete && (
                <Section title="Delete this organization">
                    <ConfirmDelete action={base} name={organization.name} text="Its original images are deleted too. Delete its Brands first." />
                </Section>
            )}
        </PortalLayout>
    );
}

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="mt-10 border-t border-stone-300 pt-6">
            <h2 className="mb-4 text-lg font-semibold">{title}</h2>
            {children}
        </section>
    );
}

function BrandSection({ brand, base, issuer }: { brand: Brand; base: string; issuer: string }) {
    return (
        <Section title={brand.name}>
            {brand.canOpen && (
                <p className="mb-4">
                    <Link href={`/workspace/${brand.slug}`} className="underline">
                        Admin panel
                    </Link>
                </p>
            )}

            <h3 className="font-medium">Domains</h3>
            <ul className="my-2 divide-y divide-stone-200 border-y border-stone-200">
                {brand.domains.map((domain) => (
                    <li key={domain.id} className="flex flex-wrap items-center gap-3 py-2">
                        <a href={domain.url} className="mr-auto underline">
                            {domain.host}
                        </a>
                        {domain.is_primary ? (
                            <span className="text-stone-600">main address</span>
                        ) : (
                            <>
                                <Form action={`${base}/domains/${domain.id}/primary`} method="put" options={{ preserveScroll: true }}>
                                    <Button secondary>Make main</Button>
                                </Form>
                                <DeleteButton action={`${base}/domains/${domain.id}`} question={`Remove ${domain.host}? The site stops answering there.`}>
                                    Remove
                                </DeleteButton>
                            </>
                        )}
                    </li>
                ))}
            </ul>
            <Form action={`${base}/domains`} method="post" className="flex flex-wrap items-end gap-3" resetOnSuccess options={{ preserveScroll: true }}>
                {({ errors, processing }) => (
                    <>
                        <Field label="Another domain" name="host" required error={errors.host} />
                        <Button secondary disabled={processing}>
                            Add domain
                        </Button>
                    </>
                )}
            </Form>

            <details className="mt-5">
                <summary className="cursor-pointer font-medium">Games and apps that sign in here{brand.apps.length > 0 && ` (${brand.apps.length})`}</summary>
                <div className="mt-3 space-y-4">
                    {brand.apps.map((app) => (
                        <div key={app.id} className="rounded-md border border-stone-300 p-4">
                            <p className="font-medium">{app.name}</p>
                            <p className="break-all">Issuer: {issuer}</p>
                            <p className="break-all">Client ID: {app.id}</p>
                            <p className="mb-3 break-all">Return addresses: {app.redirects.join(', ')}</p>
                            <DeleteButton action={`${base}/apps/${app.id}`} question={`Remove ${app.name}? Nobody can sign in with it any more.`}>
                                Remove
                            </DeleteButton>
                        </div>
                    ))}
                    <Form action={`${base}/apps`} method="post" className="max-w-md space-y-4" resetOnSuccess options={{ preserveScroll: true }}>
                        {({ errors, processing }) => (
                            <>
                                <Field label="App name" name="name" required help="People see it when they sign in." error={errors.name} />
                                <TextArea label="Return addresses, one per line" name="redirects" rows={2} defaultValue="http://127.0.0.1/callback" required help="Desktop: http://127.0.0.1/callback, on any port. Phones: a private scheme such as com.example.game:/callback. Web: the full https address of the page that receives the answer." error={errors.redirects} />
                                <Button secondary disabled={processing}>
                                    Add app
                                </Button>
                            </>
                        )}
                    </Form>
                </div>
            </details>

            <details className="mt-3">
                <summary className="cursor-pointer font-medium">Delete {brand.name}</summary>
                <div className="mt-3">
                    <ConfirmDelete
                        action={base}
                        name={brand.name}
                        text={`This deletes the site, its pages, ${brand.orders_count} orders, ${brand.donations_count} donations and ${brand.contacts_count} contacts. It cannot be undone.`}
                    />
                </div>
            </details>
        </Section>
    );
}

function ConfirmDelete({ action, name, text }: { action: string; name: string; text: string }) {
    return (
        <Form action={action} method="delete" className="max-w-md space-y-4" options={{ preserveScroll: true }}>
            {({ errors, processing }) => (
                <>
                    <p>{text}</p>
                    <Field label={`Type “${name}” to confirm`} name="confirm" autoComplete="off" required error={errors.confirm ?? errors.delete} />
                    <Button disabled={processing}>Delete {name}</Button>
                </>
            )}
        </Form>
    );
}
