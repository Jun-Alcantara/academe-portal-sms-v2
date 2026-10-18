import { useEffect, useState } from 'react';

export interface ToastMessage {
    id: number;
    tone: 'success' | 'warning' | 'error';
    text: string;
}

const tones: Record<ToastMessage['tone'], string> = {
    success: 'bg-foreground text-background',
    // No warning token exists yet; the same fixed pair Alert uses, dark value included.
    warning: 'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-100',
    error: 'bg-destructive text-destructive-foreground',
};

/**
 * How long a message stays: three seconds, and longer for a longer one,
 * so "2 items added, 1 removed, 12 prices saved" can be read before it
 * goes. Capped, so a long one still leaves on its own.
 */
function shownFor(text: string): number {
    return Math.min(3000 + text.length * 50, 8000);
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
        const shown = shownFor(message.text);
        const fade = window.setTimeout(() => setLeaving(true), shown - 400);
        const remove = window.setTimeout(() => onExpire(message.id), shown);

        return () => {
            window.clearTimeout(fade);
            window.clearTimeout(remove);
        };
    }, [message.id, message.text, onExpire]);

    return (
        <div
            className={[
                'pointer-events-auto rounded-lg px-3 py-2 text-sm shadow-lg transition-all duration-400',
                leaving ? 'translate-y-1 opacity-0' : 'translate-y-0 opacity-100',
                tones[message.tone],
            ].join(' ')}
            role="status"
        >
            {message.text}
        </div>
    );
}
