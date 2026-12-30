import { Link } from '@inertiajs/react';
import { price } from '../money';
import type { ShopItem } from '../types';

export default function ProductGrid({ items }: { items: ShopItem[] }) {
    return (
        <ul className="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-3">
            {items.map((item) => (
                <li key={item.id}>
                    <Link href={item.path} className="group block">
                        {item.image ? (
                            <img src={item.image.thumbnail} srcSet={`${item.image.small} 320w, ${item.image.thumbnail} 640w`} sizes="(min-width: 64rem) 22rem, 50vw" alt={item.image.alt} loading="lazy" className="aspect-square w-full rounded-sm object-cover" />
                        ) : (
                            <span className="block aspect-square rounded-sm border border-(--line)" />
                        )}
                        <span className="mt-3 block text-lg group-hover:underline">{item.name}</span>
                        <span className="text-(--muted)">{item.stock > 0 ? price(item.price_cents) : 'Sold'}</span>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
