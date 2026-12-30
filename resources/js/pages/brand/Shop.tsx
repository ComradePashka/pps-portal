import BrandLayout from '../../components/BrandLayout';
import Filter from '../../components/Filter';
import Pager from '../../components/Pager';
import ProductGrid from '../../components/ProductGrid';
import type { Pages, ShopItem, Tag } from '../../types';

type Props = { products: ShopItem[]; pages: Pages; filter: { q: string; tag: string; category: string }; categories: Tag[]; tags: Tag[] };

export default function Shop({ products, pages, filter, categories, tags }: Props) {
    return (
        <BrandLayout>
            <h1 className="mb-8 text-4xl font-semibold text-(--accent)">Shop</h1>
            <Filter path="/shop" filter={filter} categories={categories} tags={tags} placeholder="Search the shop" />
            {products.length > 0 ? <ProductGrid items={products} /> : <p className="text-(--muted)">Nothing found.</p>}
            <Pager pages={pages} />
        </BrandLayout>
    );
}
