import { Link } from '@inertiajs/react';
import BrandLayout from '../../components/BrandLayout';
import SupporterList from '../../components/SupporterList';
import type { Supporter } from '../../types';

export default function Supporters({ supporters }: { supporters: Supporter[] }) {
    return (
        <BrandLayout>
            <h1 className="mb-8 text-4xl font-semibold text-(--accent)">Hall of fame</h1>
            {supporters.length === 0 ? (
                <p className="text-lg">
                    Nobody is here yet.{' '}
                    <Link href="/support" className="underline">
                        Be the first
                    </Link>
                    .
                </p>
            ) : (
                <SupporterList supporters={supporters} />
            )}
        </BrandLayout>
    );
}
