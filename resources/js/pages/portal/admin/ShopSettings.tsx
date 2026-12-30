import { Form, useForm } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout, { Panel, useWorkspace } from '../../../components/AdminLayout';
import { Button, Checkbox, Field, Select, TextArea } from '../../../components/Fields';

type Shipping = { name: string; price: string; needs_address: boolean };
type Method = { id: number; provider: string; label: string; instructions: string | null; is_active: boolean };
type Provider = { key: string; label: string; fields: Record<string, string> };

export default function ShopSettings({ shipping, methods, providers }: { shipping: Shipping[]; methods: Method[]; providers: Provider[] }) {
    const [provider, setProvider] = useState(providers[0]);

    return (
        <AdminLayout title="Payment and delivery">
            <Panel title="Payment methods">
                {methods.length === 0 && <p className="mb-5">No methods yet. Customers can order, and the site tells them that you will contact them about payment.</p>}
                <ul className="space-y-8">
                    {methods.map((method) => (
                        <li key={method.id} className="border-t border-stone-200 pt-5">
                            <MethodForm method={method} provider={providers.find(({ key }) => key === method.provider)!} />
                        </li>
                    ))}
                </ul>
            </Panel>
            <Panel title="Add a payment method">
                <div className="mb-4 max-w-xl">
                    <Select label="Type" name="type" value={provider.key} onChange={(event) => setProvider(providers.find(({ key }) => key === event.target.value)!)}>
                        {providers.map(({ key, label }) => (
                            <option key={key} value={key}>
                                {label}
                            </option>
                        ))}
                    </Select>
                </div>
                <MethodForm key={provider.key} method={null} provider={provider} />
            </Panel>
            <Delivery initial={shipping} />
        </AdminLayout>
    );
}

function MethodForm({ method, provider }: { method: Method | null; provider: Provider }) {
    const { base } = useWorkspace();

    return (
        <Form action={method ? `${base}/payment-methods/${method.id}` : `${base}/payment-methods`} method={method ? 'put' : 'post'} className="max-w-xl space-y-4" resetOnSuccess={!method} options={{ preserveScroll: true }}>
            {({ errors, processing }) => (
                <>
                    {!method && <input type="hidden" name="provider" value={provider.key} />}
                    <Field label="Name for customers" name="label" defaultValue={method?.label ?? (provider.key === 'manual' ? '' : provider.label)} required error={errors.label} />
                    <TextArea label="Instructions" name="instructions" defaultValue={method?.instructions ?? ''} help="Shown with the unpaid order, for example your bank account." error={errors.instructions} />
                    {Object.entries(provider.fields).map(([key, label]) => (
                        <Field key={key} label={label} name={`credentials[${key}]`} type={/secret|token/.test(key) ? 'password' : 'text'} autoComplete="off" required={!method} placeholder={method ? 'saved, leave empty to keep' : undefined} error={errors[`credentials.${key}`]} />
                    ))}
                    <Checkbox name="is_active" value="1" defaultChecked={method?.is_active ?? true} label="Offer it to customers" />
                    <Button disabled={processing}>{method ? 'Save' : 'Add'}</Button>
                </>
            )}
        </Form>
    );
}

function Delivery({ initial }: { initial: Shipping[] }) {
    const { base } = useWorkspace();
    const { data, setData, put, processing, errors } = useForm({ options: initial });
    const messages = errors as Record<string, string>;
    const change = (index: number, values: Partial<Shipping>) => setData('options', data.options.map((option, i) => (i === index ? { ...option, ...values } : option)));

    return (
        <Panel title="Delivery options">
            <form
                className="space-y-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    put(`${base}/shop-settings/shipping`, { preserveScroll: true });
                }}
            >
                {data.options.length === 0 && <p>No options yet, for example “Pickup in Vang Vieng” or “Post worldwide”.</p>}
                {data.options.map((option, index) => (
                    <div key={index} className="flex flex-wrap items-end gap-4">
                        <Field label="Name" name={`name-${index}`} value={option.name} onChange={(event) => change(index, { name: event.target.value })} required error={messages[`options.${index}.name`]} />
                        <Field label="Price in USD" name={`price-${index}`} inputMode="decimal" value={option.price} onChange={(event) => change(index, { price: event.target.value })} required error={messages[`options.${index}.price`]} />
                        <Checkbox checked={option.needs_address} onChange={(event) => change(index, { needs_address: event.target.checked })} label="Ask for an address" />
                        <button type="button" className="underline" onClick={() => setData('options', data.options.filter((_, i) => i !== index))}>
                            Remove
                        </button>
                    </div>
                ))}
                <div className="flex gap-3">
                    <Button type="button" secondary onClick={() => setData('options', [...data.options, { name: '', price: '0', needs_address: true }])}>
                        Add option
                    </Button>
                    <Button disabled={processing}>Save delivery</Button>
                </div>
            </form>
        </Panel>
    );
}
