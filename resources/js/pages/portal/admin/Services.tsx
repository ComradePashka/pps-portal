import { Link } from '@inertiajs/react';
import AdminLayout, { LinkButton, List, Row, useWorkspace } from '../../../components/AdminLayout';

export default function Services({ services }: { services: { id: number; name: string; is_published: boolean; form: string | null }[] }) {
    const { base } = useWorkspace();

    return (
        <AdminLayout title="Services" action={<LinkButton href={`${base}/services/create`}>New service</LinkButton>}>
            <List empty="No services yet. Without them, the site does not show this section.">
                {services.map((service) => (
                    <Row key={service.id}>
                        <Link href={`${base}/services/${service.id}/edit`} className="flex-1 font-medium underline">
                            {service.name}
                        </Link>
                        <span className="text-sm text-stone-600">{[service.form ? `form: ${service.form}` : 'no form', service.is_published ? null : 'hidden'].filter(Boolean).join(', ')}</span>
                    </Row>
                ))}
            </List>
        </AdminLayout>
    );
}
