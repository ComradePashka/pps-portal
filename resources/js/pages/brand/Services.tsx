import BrandLayout from '../../components/BrandLayout';
import CoverGrid from '../../components/CoverGrid';

type Props = { services: { name: string; description: string | null; price_note: string | null; path: string; cover: string | null }[] };

export default function Services({ services }: Props) {
    return (
        <BrandLayout>
            <h1 className="mb-8 text-4xl font-semibold text-(--accent)">Services</h1>
            <CoverGrid items={services.map(({ name, description, price_note, path, cover }) => ({ title: name, path, cover, summary: [description, price_note].filter(Boolean).join(' ') }))} />
        </BrandLayout>
    );
}
