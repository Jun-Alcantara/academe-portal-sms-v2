import { usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { ToastStack, type ToastMessage } from '@/components/ui';

/**
 * What the server said about the last thing done — "Saved", "2 items
 * added" — as a toast in the corner rather than a banner on the page.
 *
 * Mounted once by each shell, so no page has to remember to show it.
 *
 * Watches the id the server gives each message, not the words. Inertia
 * keeps the old props when a new answer is equal to them, so watching
 * the words would show "1 setting changed" once and then never again.
 */
export function FlashToasts() {
    const flash = usePage().props.flash;
    const [messages, setMessages] = useState<ToastMessage[]>([]);
    const nextId = useRef(0);

    useEffect(() => {
        const arrived: ToastMessage[] = [];

        if (flash.status) {
            arrived.push({ id: nextId.current++, tone: 'success', text: flash.status });
        }

        if (flash.warning) {
            arrived.push({ id: nextId.current++, tone: 'warning', text: flash.warning });
        }

        if (arrived.length > 0) {
            setMessages((current) => [...current, ...arrived]);
        }
        // Keyed on the id alone: the words are read when it changes.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [flash.id]);

    const expire = useCallback(
        (id: number) => setMessages((current) => current.filter((message) => message.id !== id)),
        [],
    );

    return <ToastStack messages={messages} onExpire={expire} />;
}
