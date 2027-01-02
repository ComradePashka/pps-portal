import { useState } from 'react';
import { Button, Field } from './Fields';

/**
 * Account IDs and secrets. Saved ones are never sent to the browser, and their
 * inputs appear only on request: a browser may otherwise fill in the portal
 * login, which would replace the real values on the next save.
 */
export default function CredentialFields({ fields, saved, errors }: { fields: Record<string, string>; saved: boolean; errors: Record<string, string> }) {
    const [open, setOpen] = useState(!saved);
    const entries = Object.entries(fields);

    if (entries.length === 0) {
        return null;
    }

    if (!open) {
        return (
            <div className="flex flex-wrap items-center gap-3">
                <span className="text-sm">Saved: {entries.map(([, label]) => label).join(', ')}</span>
                <Button type="button" secondary onClick={() => setOpen(true)}>
                    Replace
                </Button>
            </div>
        );
    }

    return (
        <>
            {entries.map(([key, label]) => {
                const secret = /secret|token/.test(key);

                // Browsers ignore "off" next to a password field, but respect "new-password".
                return <Field key={key} label={label} name={`credentials[${key}]`} type={secret ? 'password' : 'text'} autoComplete={secret ? 'new-password' : 'off'} spellCheck={false} required={!saved} placeholder={saved ? 'leave empty to keep the saved one' : undefined} error={errors[`credentials.${key}`]} />;
            })}
            {saved && (
                <Button type="button" secondary onClick={() => setOpen(false)}>
                    Keep the saved ones
                </Button>
            )}
        </>
    );
}
