import { Form } from '@inertiajs/react';
import { useState } from 'react';
import AdminLayout, { Panel, useWorkspace } from '../../../components/AdminLayout';
import DeleteButton from '../../../components/DeleteButton';
import { Button, Checkbox, Field, Select } from '../../../components/Fields';

export type Channel = { id: number; network: string; name: string; is_default: boolean; label: string };
type Network = { key: string; label: string; fields: Record<string, string> };
type Rule = { type: string; id?: number; title?: string; channelIds: number[] | null };

const sectionNames: Record<string, string> = { image: 'Single images', gallery: 'Galleries', page: 'Pages', product: 'Products', service: 'Services' };

export default function Channels({ networks, channels, sections, collections }: { networks: Network[]; channels: Channel[]; sections: Rule[]; collections: Rule[] }) {
    const { base } = useWorkspace();
    const [network, setNetwork] = useState(networks[0]);

    return (
        <AdminLayout title="Social accounts">
            <Panel title="Accounts of this Brand">
                {channels.length === 0 && <p>No accounts yet.</p>}
                <ul className="space-y-8">
                    {channels.map((channel) => (
                        <li key={channel.id} className="border-t border-stone-200 pt-5">
                            <p className="mb-3 font-medium">{channel.label}</p>
                            <ChannelForm channel={channel} network={networks.find(({ key }) => key === channel.network)!} />
                            <div className="mt-3 flex gap-3">
                                <Form action={`${base}/channels/${channel.id}/check`} method="post" options={{ preserveScroll: true }}>
                                    <Button secondary>Check</Button>
                                </Form>
                                <DeleteButton action={`${base}/channels/${channel.id}`} question={`Remove “${channel.name}”?`} />
                            </div>
                        </li>
                    ))}
                </ul>
            </Panel>
            <Panel title="Add an account">
                <div className="mb-4 max-w-xl">
                    <Select label="Network" name="network-type" value={network.key} onChange={(event) => setNetwork(networks.find(({ key }) => key === event.target.value)!)}>
                        {networks.map(({ key, label }) => (
                            <option key={key} value={key}>
                                {label}
                            </option>
                        ))}
                    </Select>
                </div>
                <ChannelForm key={network.key} channel={null} network={network} />
            </Panel>
            {channels.length > 0 && (
                <Panel title="What goes where">
                    <p className="mb-5">These accounts are chosen for you when you share something. You can still change the choice each time.</p>
                    <ul className="divide-y divide-stone-200 border-y border-stone-200">
                        {[...sections, ...collections].map((rule) => (
                            <RuleRow key={`${rule.type}-${rule.id ?? ''}`} rule={rule} channels={channels} />
                        ))}
                    </ul>
                </Panel>
            )}
        </AdminLayout>
    );
}

function ChannelForm({ channel, network }: { channel: Channel | null; network: Network }) {
    const { base } = useWorkspace();

    return (
        <Form action={channel ? `${base}/channels/${channel.id}` : `${base}/channels`} method={channel ? 'put' : 'post'} className="max-w-xl space-y-4" resetOnSuccess={!channel} options={{ preserveScroll: true }}>
            {({ errors, processing }) => (
                <>
                    {!channel && <input type="hidden" name="network" value={network.key} />}
                    <Field label="Name for yourself" name="name" defaultValue={channel?.name} required error={errors.name} />
                    {Object.entries(network.fields).map(([key, label]) => (
                        <Field key={key} label={label} name={`credentials[${key}]`} type={key.includes('token') ? 'password' : 'text'} autoComplete="off" required={!channel} placeholder={channel ? 'saved, leave empty to keep' : undefined} error={errors[`credentials.${key}`]} />
                    ))}
                    <Checkbox name="is_default" value="1" defaultChecked={channel?.is_default ?? true} label="Use for everything on this Brand by default" />
                    <Button disabled={processing}>{channel ? 'Save account' : 'Add account'}</Button>
                </>
            )}
        </Form>
    );
}

function RuleRow({ rule, channels }: { rule: Rule; channels: Channel[] }) {
    const { base } = useWorkspace();
    const [custom, setCustom] = useState(rule.channelIds !== null);
    const title = rule.title ? `${rule.type === 'gallery' ? 'Gallery' : 'Page and pages inside it'}: ${rule.title}` : sectionNames[rule.type];

    return (
        <li className="py-4">
            <Form action={`${base}/channel-rules`} method="put" className="flex flex-wrap items-center gap-x-6 gap-y-2" options={{ preserveScroll: true }}>
                <input type="hidden" name="type" value={rule.type} />
                {rule.id && <input type="hidden" name="id" value={rule.id} />}
                <span className="min-w-56 flex-1 font-medium">{title}</span>
                <Checkbox name="custom" value="1" checked={custom} onChange={(event) => setCustom(event.target.checked)} label="Own choice" />
                {custom && channels.map(({ id, name }) => <Checkbox key={id} name="channels[]" value={id} defaultChecked={rule.channelIds?.includes(id)} label={name} />)}
                <Button secondary>Save</Button>
            </Form>
        </li>
    );
}
