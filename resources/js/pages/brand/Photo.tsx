import { Link } from '@inertiajs/react';
import BrandLayout from '../../components/BrandLayout';
import { Credits } from '../../components/Gallery';
import type { Media } from '../../types';

export default function Photo({ photo, galleries }: { photo: Media; galleries: { title: string; path: string }[] }) {
    return (
        <BrandLayout>
            <img src={photo.full} srcSet={`${photo.thumbnail} 640w, ${photo.full} 1920w`} sizes="(min-width: 72rem) 69rem, 100vw" alt={photo.alt} width={photo.width} height={photo.height} className="mx-auto max-h-[85dvh] w-auto max-w-full object-contain" />
            <div className="mt-6 max-w-2xl">
                <h1 className="text-3xl font-semibold text-(--accent)">{photo.title ?? photo.alt}</h1>
                <Credits media={photo} />
                {photo.description && <p className="mt-4 text-lg leading-relaxed whitespace-pre-line">{photo.description}</p>}
                {photo.tags.length > 0 && (
                    <p className="mt-5 flex flex-wrap gap-x-4 gap-y-2">
                        {photo.tags.map(({ name, slug }) => (
                            <Link key={slug} href={`/gallery?tag=${slug}`} className="underline">
                                {name}
                            </Link>
                        ))}
                    </p>
                )}
                <p className="mt-5 flex flex-wrap gap-x-4 gap-y-2">
                    {[...galleries, { title: 'All images', path: '/gallery' }].map(({ title, path }) => (
                        <Link key={path} href={path} className="underline">
                            {title}
                        </Link>
                    ))}
                </p>
            </div>
        </BrandLayout>
    );
}
