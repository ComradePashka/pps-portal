import type { Provider } from '../types';

export default function SocialSignIn({ providers }: { providers: Provider[] }) {
    if (providers.length === 0) {
        return null;
    }

    return (
        <div className="mt-8 space-y-3 border-t border-stone-200 pt-6">
            {providers.map(({ name, label }) => (
                <a
                    key={name}
                    href={`/auth/social/${name}/redirect`}
                    className="block rounded-md border border-stone-400 bg-white px-4 py-2 text-center font-medium hover:bg-stone-100"
                >
                    Continue with {label}
                </a>
            ))}
        </div>
    );
}
