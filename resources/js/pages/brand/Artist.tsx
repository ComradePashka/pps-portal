import BrandLayout from '../../components/BrandLayout';
import Gallery from '../../components/Gallery';
import type { BrandLink, Media } from '../../types';

export default function Artist({ artist, gallery }: { artist: { name: string; bio: string | null; links: BrandLink[] }; gallery: Media[] }) {
    return (
        <BrandLayout>
            <h1 className="text-4xl font-semibold text-(--accent)">{artist.name}</h1>
            {artist.bio && <p className="mt-5 max-w-2xl text-lg leading-relaxed whitespace-pre-line text-(--muted)">{artist.bio}</p>}
            {artist.links.length > 0 && (
                <p className="mt-5 flex flex-wrap gap-x-6 gap-y-2">
                    {artist.links.map(({ label, url }) => (
                        <a key={url} href={url} rel="noopener" className="underline">
                            {label}
                        </a>
                    ))}
                </p>
            )}
            <div className="mt-10">
                <Gallery items={gallery} />
            </div>
        </BrandLayout>
    );
}
