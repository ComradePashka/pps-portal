import { useEffect, useRef, useState } from 'react';
import type { PickedImage } from '../types';
import { useWorkspace } from './AdminLayout';
import { Button } from './Fields';

/** A dialog with the Brand's images. */
export function ImageDialog({ onPick, onClose }: { onPick: (image: PickedImage) => void; onClose: () => void }) {
    const { base } = useWorkspace();
    const dialog = useRef<HTMLDialogElement>(null);
    const [images, setImages] = useState<PickedImage[]>([]);
    const [next, setNext] = useState<number | null>(null);
    const [search, setSearch] = useState('');
    const [state, setState] = useState<'loading' | 'ready' | 'failed'>('loading');
    const request = useRef(0);

    const load = async (page: number) => {
        const id = ++request.current;
        setState('loading');

        try {
            const response = await fetch(`${base}/media/picker?${new URLSearchParams({ q: search, page: String(page) })}`, { headers: { Accept: 'application/json' } });

            if (!response.ok) {
                throw new Error();
            }

            const data = (await response.json()) as { images: PickedImage[]; next: number | null };

            // Ignore answers to an older search.
            if (id === request.current) {
                setImages((shown) => (page === 1 ? data.images : [...shown, ...data.images]));
                setNext(data.next);
                setState('ready');
            }
        } catch {
            if (id === request.current) {
                setState('failed');
            }
        }
    };

    useEffect(() => dialog.current?.showModal(), []);
    useEffect(() => {
        const timer = setTimeout(() => void load(1), search ? 300 : 0);

        return () => clearTimeout(timer);
    }, [search]);

    return (
        <dialog ref={dialog} onClose={onClose} aria-label="Choose an image" className="m-auto h-[80dvh] w-[min(60rem,95vw)] rounded-md bg-white p-5 text-stone-900 backdrop:bg-black/60">
            <div className="mb-4 flex gap-3">
                <input
                    type="search"
                    value={search}
                    onChange={(event) => setSearch(event.target.value)}
                    // The dialog may sit inside a form that Enter would submit.
                    onKeyDown={(event) => event.key === 'Enter' && event.preventDefault()}
                    placeholder="Search images"
                    aria-label="Search images"
                    className="min-w-0 flex-1 rounded-md border border-stone-400 px-3 py-2"
                />
                <Button type="button" secondary onClick={() => dialog.current?.close()}>
                    Close
                </Button>
            </div>
            {state === 'failed' && <p role="alert">The images could not be loaded. Close this window and try again.</p>}
            {state === 'ready' && images.length === 0 && <p>No images found. Upload them under Images first.</p>}
            <ul className="grid grid-cols-3 gap-3 sm:grid-cols-5">
                {images.map((image) => (
                    <li key={image.id}>
                        <button
                            type="button"
                            title={image.alt}
                            onClick={() => {
                                onPick(image);
                                dialog.current?.close();
                            }}
                        >
                            <img src={image.thumbnail} alt={image.alt} loading="lazy" className="aspect-square w-full rounded object-cover" />
                        </button>
                    </li>
                ))}
            </ul>
            {next && (
                <p className="mt-4">
                    <Button type="button" secondary disabled={state === 'loading'} onClick={() => void load(next)}>
                        Show more
                    </Button>
                </p>
            )}
        </dialog>
    );
}

/** A form field that holds one image. */
export function CoverField({ label, name, initial, error }: { label: string; name: string; initial: PickedImage | null; error?: string }) {
    const [image, setImage] = useState(initial);
    const [open, setOpen] = useState(false);

    return (
        <div>
            <p className="mb-1 text-sm font-medium">{label}</p>
            <input type="hidden" name={name} value={image?.id ?? ''} />
            <div className="flex flex-wrap items-center gap-3">
                {image && <img src={image.thumbnail} alt={image.alt} className="size-20 rounded object-cover" />}
                <Button type="button" secondary onClick={() => setOpen(true)}>
                    {image ? 'Change image' : 'Choose image'}
                </Button>
                {image && (
                    <button type="button" className="underline" onClick={() => setImage(null)}>
                        Remove
                    </button>
                )}
            </div>
            {error && <p className="mt-1 text-sm text-red-700">{error}</p>}
            {open && <ImageDialog onPick={setImage} onClose={() => setOpen(false)} />}
        </div>
    );
}

/** A form field that holds an ordered list of images. The first one is the main image. */
export function ImagesField({ label, name, initial, error }: { label: string; name: string; initial: PickedImage[]; error?: string }) {
    const [images, setImages] = useState(initial);
    const [open, setOpen] = useState(false);

    return (
        <div>
            <p className="mb-1 text-sm font-medium">{label}</p>
            <ul className="mb-3 flex flex-wrap gap-3">
                {images.map((image, index) => (
                    <li key={image.id} className="w-24 text-sm">
                        <input type="hidden" name={`${name}[]`} value={image.id} />
                        <img src={image.thumbnail} alt={image.alt} className="size-24 rounded object-cover" />
                        {index === 0 ? (
                            <span className="block text-stone-600">Main image</span>
                        ) : (
                            <button type="button" className="block underline" onClick={() => setImages([image, ...images.filter(({ id }) => id !== image.id)])}>
                                Make main
                            </button>
                        )}
                        <button type="button" className="underline" onClick={() => setImages(images.filter(({ id }) => id !== image.id))}>
                            Remove
                        </button>
                    </li>
                ))}
            </ul>
            <Button type="button" secondary onClick={() => setOpen(true)}>
                Add image
            </Button>
            {error && <p className="mt-1 text-sm text-red-700">{error}</p>}
            {open && <ImageDialog onPick={(image) => setImages((chosen) => (chosen.some(({ id }) => id === image.id) ? chosen : [...chosen, image]))} onClose={() => setOpen(false)} />}
        </div>
    );
}
