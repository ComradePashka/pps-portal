import { Link } from '@inertiajs/react';
import BrandLayout from '../../components/BrandLayout';
import PaymentDetails from '../../components/PaymentDetails';
import { price } from '../../money';
import type { PaymentInfo } from '../../types';

type Props = {
    donation: { token: string; name: string; message: string | null; amount_cents: number; status: 'pending' | 'review' | 'paid' | 'refunded'; goal: string; listed: boolean };
    method: PaymentInfo | null;
};

const titles = { pending: 'Thank you! One step left', review: 'Your payment is being checked', paid: 'Thank you for your support!', refunded: 'Your money was returned' };

export default function Donation({ donation, method }: Props) {
    return (
        <BrandLayout>
            <div className="max-w-2xl">
                <h1 className="text-4xl font-semibold text-balance text-(--accent)">{titles[donation.status]}</h1>
                <p className="mt-4 text-xl">
                    {price(donation.amount_cents)} for {donation.goal}
                </p>
                {donation.status === 'pending' && (
                    <>
                        <section className="mt-8 rounded-sm border border-(--accent) p-5">
                            <h2 className="text-xl font-semibold">Please send {price(donation.amount_cents)}, or the same value in another currency</h2>
                            <PaymentDetails method={method} payAction={`/donations/${donation.token}/pay`} />
                        </section>
                        <p className="mt-4 text-(--muted)">{method?.online ? '' : 'We confirm payments by hand, so this can take a day or two. '}Keep the address of this page to follow it.</p>
                    </>
                )}
                {donation.listed && (
                    <p className="mt-6">
                        You are in our{' '}
                        <Link href="/supporters" className="underline">
                            hall of fame
                        </Link>
                        .
                    </p>
                )}
            </div>
        </BrandLayout>
    );
}
