import { Form, Link } from '@inertiajs/react';
import AdminLayout, { LinkButton, List, Row, useWorkspace } from '../../../components/AdminLayout';
import { Button } from '../../../components/Fields';
import Pager from '../../../components/Pager';
import { price } from '../../../money';
import type { Pages, PickedImage } from '../../../types';

type ProductRow = { id: number; name: string; sku: string; price_cents: number; stock: number; is_published: boolean; category: string | null; image: PickedImage | null };

export default function Products({ products, pages, filter }: { products: ProductRow[]; pages: Pages; filter: { q: string } }) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title="Products" action={<LinkButton href={`${base}/products/create`}>New product</LinkButton>}>
            <Form action={`${base}/products`} method="get" className="mb-5 flex gap-3">
                <input type="search" name="q" defaultValue={filter.q} placeholder="Name, SKU, category or tag" aria-label="Search products" className="min-w-0 flex-1 rounded-md border border-stone-400 bg-white px-3 py-2" />
                <Button secondary>Search</Button>
            </Form>
            <List empty="No products here.">
                {products.map((product) => (
                    <Row key={product.id}>
                        {product.image && <img src={product.image.thumbnail} alt="" className="size-14 rounded object-cover" />}
                        <Link href={`${base}/products/${product.id}/edit`} className="flex-1 font-medium underline">
                            {product.name}
                        </Link>
                        <span className="text-sm text-stone-600">{[product.sku, product.category, product.is_published ? null : 'hidden'].filter(Boolean).join(', ')}</span>
                        <span className="tabular-nums">{price(product.price_cents)}</span>
                        <span className="w-24 text-right text-sm">{product.stock > 0 ? `${product.stock} in stock` : 'Sold out'}</span>
                    </Row>
                ))}
            </List>
            <Pager pages={pages} />
        </AdminLayout>
    );
}
