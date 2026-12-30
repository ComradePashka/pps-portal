import { Link, usePage } from '@inertiajs/react';
import BrandLayout from '../../components/BrandLayout';
import Gallery from '../../components/Gallery';
import ProductGrid from '../../components/ProductGrid';
import RichHtml from '../../components/RichHtml';
import type { Media, SharedProps, ShopItem, SitePage } from '../../types';

type Props = {
    description: string | null;
    body: string;
    services: { name: string; description: string | null; path: string }[];
    gallery: Media[];
    products: ShopItem[];
    artists: { name: string; slug: string }[];
};

function Section({ title, more, children }: { title: string; more?: string; children: React.ReactNode }) {
    return (
        <section className="py-10">
            <div className="mb-6 flex items-baseline justify-between">
                <h2 className="text-3xl font-semibold">{title}</h2>
                {more && (
                    <Link href={more} className="underline">
                        See all
                    </Link>
                )}
            </div>
            {children}
        </section>
    );
}

export default function Home({ description, body, services, gallery, products, artists }: Props) {
    const { brand, links } = usePage<SharedProps & SitePage>().props;

    return (
        <BrandLayout>
            <section className="max-w-3xl py-10 sm:py-16">
                <h1 className="text-5xl font-semibold tracking-tight text-balance text-(--accent) sm:text-7xl">{brand!.name}</h1>
                {brand!.tagline && <p className="mt-5 text-2xl text-balance">{brand!.tagline}</p>}
                {description && <p className="mt-6 text-lg leading-relaxed text-(--muted)">{description}</p>}
                {links[0] && (
                    <a href={links[0].url} rel="noopener" className="mt-8 inline-block rounded-sm bg-(--accent) px-6 py-3 font-semibold text-(--accent-ink)">
                        Contact us on {links[0].label}
                    </a>
                )}
            </section>

            <RichHtml html={body} className="max-w-3xl py-6" />

            {services.length > 0 && (
                <Section title="Services">
                    <ul className="divide-y divide-(--line) border-y border-(--line)">
                        {services.map((service) => (
                            <li key={service.path} className="py-5">
                                <Link href={service.path} className="text-xl underline-offset-4 hover:underline">
                                    {service.name}
                                </Link>
                                {service.description && <p className="mt-1 text-(--muted)">{service.description}</p>}
                            </li>
                        ))}
                    </ul>
                </Section>
            )}

            {gallery.length > 0 && (
                <Section title="Gallery" more="/gallery">
                    <Gallery items={gallery} />
                </Section>
            )}

            {products.length > 0 && (
                <Section title="Shop" more="/shop">
                    <ProductGrid items={products} />
                </Section>
            )}

            {artists.length > 0 && (
                <Section title="Artists">
                    <ul className="flex flex-wrap gap-x-8 gap-y-3 text-xl">
                        {artists.map(({ name, slug }) => (
                            <li key={slug}>
                                <Link href={`/artists/${slug}`} className="underline">
                                    {name}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </Section>
            )}
        </BrandLayout>
    );
}
