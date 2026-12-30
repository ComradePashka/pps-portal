import { Form, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import BrandLayout from '../../components/BrandLayout';
import { price } from '../../money';
import type { ShopItem } from '../../types';

type Props = {
    lines: { product: ShopItem; quantity: number }[];
    shipping: { name: string; price_cents: number; needs_address: boolean }[];
    payment: { id: number; label: string }[];
};

const control = 'w-full rounded-sm border border-(--line) bg-transparent px-3 py-2';

function Input({ label, error, children }: { label: string; error?: string; children: React.ReactNode }) {
    return (
        <label className="block">
            <span className="mb-1 block font-medium">{label}</span>
            {children}
            {error && (
                <span role="alert" className="mt-1 block font-medium">
                    {error}
                </span>
            )}
        </label>
    );
}

export default function Cart({ lines, shipping, payment }: Props) {
    const [delivery, setDelivery] = useState(0);
    const goods = lines.reduce((sum, { product, quantity }) => sum + product.price_cents * quantity, 0);
    const total = goods + (shipping[delivery]?.price_cents ?? 0);
    const change = (id: number, quantity: number) => router.post('/cart', { product_id: id, quantity }, { preserveScroll: true });

    if (lines.length === 0) {
        return (
            <BrandLayout>
                <h1 className="text-4xl font-semibold text-(--accent)">Your cart is empty</h1>
                <Link href="/shop" className="mt-6 inline-block text-lg underline">
                    Go to the shop
                </Link>
            </BrandLayout>
        );
    }

    return (
        <BrandLayout>
            <h1 className="mb-8 text-4xl font-semibold text-(--accent)">Cart</h1>
            <ul className="divide-y divide-(--line) border-y border-(--line)">
                {lines.map(({ product, quantity }) => (
                    <li key={product.id} className="flex flex-wrap items-center gap-4 py-4">
                        {product.image && <img src={product.image.small} alt="" className="size-20 rounded-sm object-cover" />}
                        <Link href={product.path} className="min-w-40 flex-1 text-lg underline-offset-4 hover:underline">
                            {product.name}
                        </Link>
                        {product.stock > 1 && (
                            <input
                                type="number"
                                key={quantity}
                                aria-label={`Quantity of ${product.name}`}
                                min={1}
                                max={product.stock}
                                defaultValue={quantity}
                                onBlur={(event) => Number(event.target.value) !== quantity && change(product.id, Math.max(1, Number(event.target.value)))}
                                className="w-20 rounded-sm border border-(--line) bg-transparent px-2 py-1"
                            />
                        )}
                        <span className="w-24 text-right tabular-nums">{price(product.price_cents * quantity)}</span>
                        <button type="button" onClick={() => change(product.id, 0)} className="underline">
                            Remove
                        </button>
                    </li>
                ))}
            </ul>

            <Form action="/checkout" method="post" className="mt-10 max-w-xl space-y-5">
                {({ errors, processing }) => (
                    <>
                        <input type="hidden" name="total" value={total} />
                        {shipping.length > 0 && (
                            <Input label="Delivery" error={errors.shipping}>
                                <select name="shipping" value={delivery} onChange={(event) => setDelivery(Number(event.target.value))} className={control}>
                                    {shipping.map((option, index) => (
                                        <option key={option.name} value={index} className="text-black">
                                            {option.name}, {option.price_cents === 0 ? 'free' : price(option.price_cents)}
                                        </option>
                                    ))}
                                </select>
                            </Input>
                        )}
                        <Input label="Your name" error={errors.name}>
                            <input name="name" required autoComplete="name" className={control} />
                        </Input>
                        <Input label="Email" error={errors.email}>
                            <input name="email" type="email" required autoComplete="email" className={control} />
                        </Input>
                        <Input label="Phone or messenger (optional)" error={errors.phone}>
                            <input name="phone" autoComplete="tel" className={control} />
                        </Input>
                        {shipping[delivery]?.needs_address && (
                            <Input label="Delivery address, with country and postcode" error={errors.address}>
                                <textarea name="address" required rows={3} autoComplete="street-address" className={control} />
                            </Input>
                        )}
                        <Input label="Note (optional)" error={errors.note}>
                            <textarea name="note" rows={2} className={control} />
                        </Input>
                        {payment.length > 0 ? (
                            <fieldset>
                                <legend className="mb-1 font-medium">Payment</legend>
                                {payment.map(({ id, label }, index) => (
                                    <label key={id} className="flex items-center gap-2 py-1">
                                        <input type="radio" name="payment" value={id} defaultChecked={index === 0} /> {label}
                                    </label>
                                ))}
                                {errors.payment && <p role="alert">{errors.payment}</p>}
                            </fieldset>
                        ) : (
                            <p>We will contact you about payment.</p>
                        )}
                        <p className="text-2xl font-semibold">Total {price(total)}</p>
                        {(errors.cart ?? errors.total) && (
                            <p role="alert" className="font-medium">
                                {errors.cart ?? errors.total}
                            </p>
                        )}
                        <button disabled={processing} className="rounded-sm bg-(--accent) px-6 py-3 font-semibold text-(--accent-ink) disabled:opacity-60">
                            Place order
                        </button>
                    </>
                )}
            </Form>
        </BrandLayout>
    );
}
