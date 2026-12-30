import { Form, Link } from '@inertiajs/react';
import AdminLayout, { useWorkspace } from '../../../components/AdminLayout';
import DeleteButton from '../../../components/DeleteButton';
import { Button, Checkbox, Field } from '../../../components/Fields';
import { ImagesField } from '../../../components/ImagePicker';
import RichTextField from '../../../components/RichTextField';
import SeoFields from '../../../components/SeoFields';
import type { PickedImage } from '../../../types';

type Props = {
    product: {
        id: number;
        name: string;
        slug: string;
        sku: string;
        description: string | null;
        price: string;
        stock: number;
        category: string | null;
        tags: string;
        seo_title: string | null;
        seo_description: string | null;
        is_published: boolean;
        path: string;
        images: PickedImage[];
    } | null;
    categories: string[];
};

export default function ProductEditor({ product, categories }: Props) {
    const { base, url } = useWorkspace();

    return (
        <AdminLayout
            title={product ? product.name : 'New product'}
            action={
                product && (
                    <span className="flex flex-wrap items-center gap-5">
                        <a href={`${url?.replace(/\/$/, '')}${product.path}`} className="underline">
                            View
                        </a>
                        <Link href={`${base}/share/product/${product.id}`} className="underline">
                            Share
                        </Link>
                        <DeleteButton action={`${base}/products/${product.id}`} question={`Delete “${product.name}”?`} />
                    </span>
                )
            }
        >
            <Form action={product ? `${base}/products/${product.id}` : `${base}/products`} method={product ? 'put' : 'post'} className="space-y-5" options={{ preserveScroll: true }}>
                {({ errors, processing }) => (
                    <>
                        <Field label="Name" name="name" defaultValue={product?.name} required error={errors.name} />
                        <ImagesField label="Images" name="images" initial={product?.images ?? []} error={errors.images} />
                        <div className="grid gap-5 sm:grid-cols-3">
                            <Field label="Price in USD" name="price" inputMode="decimal" defaultValue={product?.price} required error={errors.price} />
                            <Field label="In stock" name="stock" type="number" min={0} defaultValue={product?.stock ?? 1} required help="1 for a unique item." error={errors.stock} />
                            <Field label="SKU" name="sku" defaultValue={product?.sku} help="Empty: made for you." error={errors.sku} />
                        </div>
                        <RichTextField label="Description" name="description" initial={product?.description ?? null} error={errors.description} />
                        <Field label="Category" name="category" list="categories" defaultValue={product?.category ?? ''} help="Choose one or type a new name." error={errors.category} />
                        <datalist id="categories">
                            {categories.map((name) => (
                                <option key={name} value={name} />
                            ))}
                        </datalist>
                        <Field label="Tags" name="tags" defaultValue={product?.tags} help="Separate with commas." error={errors.tags} />
                        <Checkbox name="is_published" value="1" defaultChecked={product?.is_published ?? false} label="Show in the shop" />
                        <SeoFields values={product} errors={errors} prefix="/shop/" />
                        <Button disabled={processing}>{product ? 'Save product' : 'Create product'}</Button>
                    </>
                )}
            </Form>
        </AdminLayout>
    );
}
