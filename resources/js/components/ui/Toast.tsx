import { useEffect, useState } from 'react';

export interface ToastMessage {
    id: number;
    tone: 'success' | 'error';
    text: string;
}

/**
 * A short message that appears in the corner and fades on its own.
 * Nothing is stored — it exists for as long as it is on screen.
 */
export function ToastStack({
    messages,
    onExpire,
}: {
    messages: ToastMessage[];
    onExpire: (id: number) => void;
}) {
    return (
        <div
            className="pointer-events-none fixed bottom-4 end-4 z-90 flex flex-col gap-2"
            aria-live="polite"
        >
            {messages.map((message) => (
                <Toast key={message.id} message={message} onExpire={onExpire} />
            ))}
        </div>
    );
}

function Toast({
    message,
    onExpire,
}: {
    message: ToastMessage;
    onExpire: (id: number) => void;
}) {
    const [leaving, setLeaving] = useState(false);

    useEffect(() => {
        const fade = window.setTimeout(() => setLeaving(true), 2600);
        const remove = window.setTimeout(() => onExpire(message.id), 3000);

        return () => {
            window.clearTimeout(fade);
            window.clearTimeout(remove);
        };
    }, [message.id, onExpire]);

    return (
        <div
            className={[
                'pointer-events-auto rounded-lg px-3 py-2 text-sm shadow-lg transition-all duration-400',
                leaving ? 'translate-y-1 opacity-0' : 'translate-y-0 opacity-100',
                message.tone === 'success'
                    ? 'bg-foreground text-background'
                    : 'bg-destructive text-destructive-foreground',
            ].join(' ')}
            role="status"
        >
            {message.text}
        </div>
    );
}
