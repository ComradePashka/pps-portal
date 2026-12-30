import { useSyncExternalStore } from 'react';

const never = () => () => undefined;

/**
 * An exact time in the reader's own time zone. The server does not know the
 * zone, so its HTML shows UTC until the page starts in the browser.
 */
export default function Time({ value, dateOnly = false }: { value: string; dateOnly?: boolean }) {
    const local = useSyncExternalStore(never, () => true, () => false);
    const text = new Intl.DateTimeFormat(local ? undefined : 'en', {
        dateStyle: 'medium',
        timeStyle: dateOnly ? undefined : 'short',
        timeZone: local ? undefined : 'UTC',
    }).format(new Date(value));

    return <time dateTime={value}>{local || dateOnly ? text : `${text} UTC`}</time>;
}
