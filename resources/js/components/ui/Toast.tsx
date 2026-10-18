import { useEffect, useState } from 'react';

export interface ToastMessage {
    id: number;
    tone: 'success' | 'warning' | 'error';
    text: string;
}

const tones: Record<ToastMessage['tone'], string> = {
    // No success token exists yet; the same fixed pair Badge uses, dark value included.
    success: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-100',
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
                'pointer-events-auto flex items-center gap-x-2 rounded-lg px-3 py-2 text-sm shadow-lg transition-all duration-400',
                leaving ? 'translate-y-1 opacity-0' : 'translate-y-0 opacity-100',
                tones[message.tone],
            ].join(' ')}
            role="status"
        >
            {message.tone === 'success' && <ThumbsUpIcon />}
            {message.text}
        </div>
    );
}

function ThumbsUpIcon() {
    return (
        <svg
            className="size-4 shrink-0"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M7 10v12" />
            <path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z" />
        </svg>
    );
}
