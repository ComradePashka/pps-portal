import { Form, Link } from '@inertiajs/react';
import BrandInput, { control, PaymentChoice } from '../../components/BrandInput';
import BrandLayout from '../../components/BrandLayout';
import GoalProgress from '../../components/GoalProgress';
import RichHtml from '../../components/RichHtml';
import SupporterList from '../../components/SupporterList';
import type { Goal as GoalData, Supporter } from '../../types';

type Props = { goal: GoalData & { body: string; collected: boolean }; methods: { id: number; label: string }[]; supporters: Supporter[] };

export default function Goal({ goal, methods, supporters }: Props) {
    const left = Math.max(100, goal.target_cents - goal.collected_cents);

    return (
        <BrandLayout>
            <Link href="/support" className="underline">
                Support us
            </Link>
            <div className="mt-2 grid gap-10 md:grid-cols-2">
                <div>
                    <h1 className="text-4xl font-semibold text-balance text-(--accent)">{goal.title}</h1>
                    {goal.summary && <p className="mt-4 text-xl text-(--muted)">{goal.summary}</p>}
                    {goal.cover && <img src={goal.cover} alt="" className="mt-6 w-full rounded-sm" />}
                    <RichHtml html={goal.body} className="mt-8" />
                </div>
                <div>
                    <GoalProgress collected={goal.collected_cents} target={goal.target_cents} />
                    {goal.collected ? (
                        <p className="mt-6 text-xl font-semibold">This goal is reached. Thank you!</p>
                    ) : (
                        <Form action={goal.path} method="post" className="mt-8 space-y-5">
                            {({ errors, processing }) => (
                                <>
                                    <BrandInput label="Amount in USD" error={errors.amount}>
                                        <input name="amount" required inputMode="decimal" defaultValue={left < 1000 ? (left / 100).toFixed(2) : '10'} className={control} />
                                    </BrandInput>
                                    <BrandInput label="Your name or nickname" error={errors.name}>
                                        <input name="name" required maxLength={100} autoComplete="nickname" className={control} />
                                    </BrandInput>
                                    <BrandInput label="Email, never shown on the site" error={errors.email}>
                                        <input name="email" type="email" required autoComplete="email" className={control} />
                                    </BrandInput>
                                    <BrandInput label="Message (optional)" error={errors.message}>
                                        <textarea name="message" rows={3} maxLength={1000} className={control} />
                                    </BrandInput>
                                    <label className="flex items-start gap-2">
                                        <input type="checkbox" name="is_public" value="1" defaultChecked className="mt-1" />
                                        <span>Show my name and message in the hall of fame</span>
                                    </label>
                                    <PaymentChoice methods={methods} error={errors.payment} />
                                    <button disabled={processing} className="rounded-sm bg-(--accent) px-6 py-3 font-semibold text-(--accent-ink) disabled:opacity-60">
                                        Continue
                                    </button>
                                </>
                            )}
                        </Form>
                    )}
                </div>
            </div>
            {supporters.length > 0 && (
                <section className="mt-16">
                    <h2 className="mb-6 text-3xl font-semibold">Already helped</h2>
                    <SupporterList supporters={supporters} />
                </section>
            )}
        </BrandLayout>
    );
}
