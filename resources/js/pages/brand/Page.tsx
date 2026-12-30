import { Link } from '@inertiajs/react';
import BrandLayout from '../../components/BrandLayout';
import CoverGrid from '../../components/CoverGrid';
import RequestForm from '../../components/RequestForm';
import RichHtml from '../../components/RichHtml';
import type { RequestFormData } from '../../types';

type Props = {
    title: string;
    summary: string | null;
    body: string;
    parent: { title: string; path: string } | null;
    subpages: { title: string; summary: string | null; path: string; cover: string | null }[];
    form: RequestFormData | null;
};

export default function Page({ title, summary, body, parent, subpages, form }: Props) {
    return (
        <BrandLayout>
            <div className="max-w-3xl">
                {parent && (
                    <Link href={parent.path} className="underline">
                        {parent.title}
                    </Link>
                )}
                <h1 className="text-4xl font-semibold text-balance text-(--accent)">{title}</h1>
                {summary && <p className="mt-4 text-xl text-(--muted)">{summary}</p>}
                <RichHtml html={body} className="mt-8" />
            </div>
            {subpages.length > 0 && (
                <div className="mt-10">
                    <CoverGrid items={subpages} />
                </div>
            )}
            {form && (
                <div className="mt-12">
                    <RequestForm form={form} />
                </div>
            )}
        </BrandLayout>
    );
}
