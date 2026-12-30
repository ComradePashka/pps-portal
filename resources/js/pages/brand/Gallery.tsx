import { Link } from '@inertiajs/react';
import BrandLayout from '../../components/BrandLayout';
import CoverGrid from '../../components/CoverGrid';
import Filter from '../../components/Filter';
import MediaGallery from '../../components/Gallery';
import Pager from '../../components/Pager';
import type { Media, Pages, Tag } from '../../types';

type Props = {
    title: string;
    description: string | null;
    path: string;
    gallery: Media[];
    pages: Pages;
    filter: { q: string; tag: string };
    tags: Tag[];
    folders: { title: string; path: string; cover: string | null }[];
};

export default function Gallery({ title, description, path, gallery, pages, filter, tags, folders }: Props) {
    const filtered = Boolean(filter.q || filter.tag);

    return (
        <BrandLayout>
            {path !== '/gallery' && (
                <Link href="/gallery" className="underline">
                    All galleries
                </Link>
            )}
            <h1 className="mb-4 text-4xl font-semibold text-(--accent)">{title}</h1>
            {description && <p className="mb-8 max-w-2xl text-lg whitespace-pre-line text-(--muted)">{description}</p>}
            {folders.length > 0 && (
                <div className="mb-12">
                    <CoverGrid items={folders} />
                </div>
            )}
            {(gallery.length > 0 || filtered) && <Filter path={path} filter={filter} tags={tags} placeholder="Search images" />}
            {gallery.length > 0 ? (
                <MediaGallery items={gallery} />
            ) : (
                <p className="text-(--muted)">{filtered ? 'Nothing matches. Try fewer words or another tag.' : 'The first photos are on their way.'}</p>
            )}
            <Pager pages={pages} />
        </BrandLayout>
    );
}
