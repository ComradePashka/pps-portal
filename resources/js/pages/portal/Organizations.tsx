import { Form, Link } from '@inertiajs/react';
import { Button, Field } from '../../components/Fields';
import PortalLayout from '../../components/PortalLayout';

type Props = { organizations: { name: string; slug: string; brands: string[]; owners: string[] }[]; canCreate: boolean };

export default function Organizations({ organizations, canCreate }: Props) {
    return (
        <PortalLayout title="Organizations" wide>
            {organizations.length === 0 && <p>No organizations yet.</p>}
            <ul className="divide-y divide-stone-200 border-y border-stone-200">
                {organizations.map((organization) => (
                    <li key={organization.slug} className="py-4">
                        <Link href={`/organizations/${organization.slug}`} className="font-medium underline">
                            {organization.name}
                        </Link>
                        <p>{organization.brands.length > 0 ? organization.brands.join(', ') : 'No Brands yet'}</p>
                        <p className="text-sm text-stone-600">Owners: {organization.owners.join(', ')}</p>
                    </li>
                ))}
            </ul>
            {canCreate && (
                <section className="mt-10">
                    <h2 className="mb-4 text-lg font-semibold">New organization</h2>
                    <Form action="/organizations" method="post" className="max-w-md space-y-4">
                        {({ errors, processing }) => (
                            <>
                                <Field label="Name" name="name" required error={errors.name} />
                                <Field label="Owner's email" name="owner" type="email" required help="The owner needs a verified account." error={errors.owner} />
                                <Button disabled={processing}>Create</Button>
                            </>
                        )}
                    </Form>
                </section>
            )}
        </PortalLayout>
    );
}
