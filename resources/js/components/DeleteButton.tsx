import { Form } from '@inertiajs/react';
import { Button } from './Fields';

export default function DeleteButton({ action, question, children = 'Delete' }: { action: string; question: string; children?: string }) {
    return (
        <Form action={action} method="delete" options={{ preserveScroll: true }} onBefore={() => confirm(question)}>
            <Button secondary>{children}</Button>
        </Form>
    );
}
