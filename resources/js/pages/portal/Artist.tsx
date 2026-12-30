import { Form, Link } from '@inertiajs/react';
import { Button, Field, TextArea } from '../../components/Fields';
import LinksField from '../../components/LinksField';
import MediaRow from '../../components/MediaRow';
import PortalLayout from '../../components/PortalLayout';
import type { BrandLink, Media } from '../../types';

type Props = {
    profile: { name: string; bio: string | null; links: BrandLink[] | null };
    memberships: { name: string; slug: string }[];
    contributions: (Media & { brandName: string })[];
};

export default function Artist({ profile, memberships, contributions }: Props) {
    return (
        <PortalLayout title="Artist profile" wide>
            <Form action="/artist" method="put" className="space-y-4">
                {({ errors, processing }) => (
                    <>
                        <Field label="Artist name" name="name" defaultValue={profile.name} required error={errors.name} />
                        <TextArea label="About you" name="bio" rows={5} defaultValue={profile.bio ?? ''} error={errors.bio} />
                        <LinksField label="Your contacts, shown on your artist page" initial={profile.links ?? []} errors={errors} />
                        <Button disabled={processing}>Save profile</Button>
                    </>
                )}
            </Form>

            <section className="mt-10">
                <h2 className="mb-3 text-lg font-semibold">Your published work</h2>
                <p className="mb-3 text-stone-600">Removing work takes it off that Brand only. Your original and its credits are kept.</p>
                {contributions.length === 0 && <p>Nothing published yet.</p>}
                <ul className="divide-y divide-stone-200">
                    {contributions.map((use) => (
                        <MediaRow key={use.useId} media={use}>
                            <Form action={`/brand-media/${use.useId}`} method="delete">
                                <Button secondary>Remove from {use.brandName}</Button>
                            </Form>
                        </MediaRow>
                    ))}
                </ul>
            </section>

            {memberships.length > 0 && (
                <section className="mt-10">
                    <h2 className="mb-3 text-lg font-semibold">Brands you work with</h2>
                    <ul className="divide-y divide-stone-200">
                        {memberships.map(({ name, slug }) => (
                            <li key={slug} className="flex items-center justify-between py-3">
                                <Link href={`/workspace/${slug}`} className="underline">
                                    {name}
                                </Link>
                                <Form action={`/artist/brands/${slug}`} method="delete" onBefore={() => confirm(`Leave ${name}? Your published work stays online until you remove it.`)}>
                                    <Button secondary>Leave</Button>
                                </Form>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
        </PortalLayout>
    );
}
