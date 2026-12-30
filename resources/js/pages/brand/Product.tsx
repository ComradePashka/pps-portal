import { Form, Link } from '@inertiajs/react';
import { useState } from 'react';
import BrandLayout from '../../components/BrandLayout';
import Lightbox from '../../components/Lightbox';
import RichHtml from '../../components/RichHtml';
import { price } from '../../money';
import type { Media, ShopItem, Tag } from '../../types';

type Props = { product: ShopItem & { sku: string; description: string; images: Media[]; tags: Tag[] } };

export default function Product({ product }: Props) {
    const [open, setOpen] = useState<number | null>(null);

    return (
        <BrandLayout>
            <div className="grid gap-10 md:grid-cols-2">
                <div className="grid grid-cols-4 gap-3 self-start">
                    {product.images.map((image, index) => (
                        <button key={image.id} type="button" onClick={() => setOpen(index)} aria-label={`Enlarge: ${image.alt}`} className={index === 0 ? 'col-span-4' : ''}>
                            <img src={index === 0 ? image.full : image.small} alt={image.alt} className="aspect-square w-full rounded-sm object-cover" />
                        </button>
                    ))}
                </div>
                <div>
                    <Link href="/shop" className="underline">
                        Shop
                    </Link>
                    <h1 className="mt-2 text-4xl font-semibold text-balance text-(--accent)">{product.name}</h1>
                    <p className="mt-4 text-2xl">{price(product.price_cents)}</p>
                    {product.stock > 0 ? (
                        <Form action="/cart" method="post" className="mt-6 flex items-end gap-4">
                            <input type="hidden" name="product_id" value={product.id} />
                            {product.stock > 1 ? (
                                <label>
                                    <span className="mb-1 block text-sm">Quantity</span>
                                    <input type="number" name="quantity" min={1} max={product.stock} defaultValue={1} className="w-24 rounded-sm border border-(--line) bg-transparent px-3 py-3" />
                                </label>
                            ) : (
                                <input type="hidden" name="quantity" value={1} />
                            )}
                            <button className="rounded-sm bg-(--accent) px-6 py-3 font-semibold text-(--accent-ink)">Add to cart</button>
                        </Form>
                    ) : (
                        <p className="mt-6 text-lg font-semibold">Sold</p>
                    )}
                    {product.stock === 1 && <p className="mt-3 text-(--muted)">Only one available.</p>}
                    <RichHtml html={product.description} className="mt-8" />
                    <p className="mt-8 text-sm text-(--muted)">
                        {[product.category, `SKU ${product.sku}`].filter(Boolean).join(', ')}
                    </p>
                    <p className="mt-2 flex flex-wrap gap-x-4 text-sm">
                        {product.tags.map(({ name, slug }) => (
                            <Link key={slug} href={`/shop?tag=${slug}`} className="underline">
                                {name}
                            </Link>
                        ))}
                    </p>
                </div>
            </div>
            {open !== null && <Lightbox items={product.images} index={open} onMove={setOpen} onClose={() => setOpen(null)} />}
        </BrandLayout>
    );
}
