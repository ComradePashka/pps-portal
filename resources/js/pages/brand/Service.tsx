import BrandLayout from '../../components/BrandLayout';
import RequestForm from '../../components/RequestForm';
import RichHtml from '../../components/RichHtml';
import type { RequestFormData } from '../../types';

type Props = {
    service: { id: number; name: string; description: string | null; price_note: string | null; contacts: string | null; body: string };
    form: RequestFormData | null;
};

export default function Service({ service, form }: Props) {
    return (
        <BrandLayout>
            <div className="max-w-3xl">
                <h1 className="text-4xl font-semibold text-balance text-(--accent)">{service.name}</h1>
                {service.description && <p className="mt-4 text-xl text-(--muted)">{service.description}</p>}
                {service.price_note && <p className="mt-4 text-lg font-semibold">{service.price_note}</p>}
                <RichHtml html={service.body} className="mt-8" />
                {service.contacts && <p className="mt-8 text-lg whitespace-pre-line">{service.contacts}</p>}
            </div>
            {form && (
                <div className="mt-12">
                    <RequestForm form={form} serviceId={service.id} />
                </div>
            )}
        </BrandLayout>
    );
}
