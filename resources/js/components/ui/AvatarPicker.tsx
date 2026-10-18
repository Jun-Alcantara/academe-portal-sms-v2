import { useEffect, useId, useRef, useState } from 'react';
import { Avatar } from './Avatar';

interface AvatarPickerProps {
    /** Whose picture this is — the initials shown until one is chosen. */
    name: string;
    /** The picture already saved, or null when they have none. */
    currentUrl: string | null;
    /** The file chosen but not yet saved. Held by whoever owns the form. */
    file: File | null;
    onChange: (file: File | null) => void;
    /** True while the person looking may not change this picture. */
    readOnly?: boolean;
}

/**
 * Choosing someone's profile picture, by clicking the picture itself.
 *
 * The circle is the control: hover or focus it and it offers to change, and a
 * file can be dropped straight onto it. What is drawn is always what will be
 * saved — the moment a file is chosen the circle shows it, so the only
 * question that matters ("does this look right?") is answered before saving,
 * not after.
 *
 * Nothing is saved here. The chosen file is handed up, and the form that owns
 * it decides when it goes.
 */
export function AvatarPicker({ name, currentUrl, file, onChange, readOnly = false }: AvatarPickerProps) {
    const input = useRef<HTMLInputElement>(null);
    const inputId = useId();
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);

    /* A blob URL holds the file in memory until it is let go, so each one is
       released as soon as it stops being the one on screen — including when
       the page is left part-way through choosing. */
    useEffect(() => {
        if (file === null) {
            setPreviewUrl(null);

            return;
        }

        const url = URL.createObjectURL(file);
        setPreviewUrl(url);

        return () => URL.revokeObjectURL(url);
    }, [file]);

    /* Without this the same file chosen twice in a row fires no change event
       at all, so undoing and re-picking it would appear to do nothing. */
    const choose = (picked: File | null) => {
        if (input.current) {
            input.current.value = '';
        }

        onChange(picked);
    };

    const shown = previewUrl ?? currentUrl;

    if (readOnly) {
        return <Avatar name={name} src={shown} size="xl" />;
    }

    return (
        <div className="relative shrink-0">
            <input
                ref={input}
                id={inputId}
                type="file"
                accept="image/png,image/jpeg,image/webp"
                className="sr-only"
                onChange={(event) => choose(event.target.files?.[0] ?? null)}
            />

            <button
                type="button"
                onClick={() => input.current?.click()}
                aria-label={`${name} — choose a profile picture`}
                onDragOver={(event) => event.preventDefault()}
                onDrop={(event) => {
                    event.preventDefault();
                    const dropped = event.dataTransfer.files[0];
                    if (dropped?.type.startsWith('image/')) {
                        choose(dropped);
                    }
                }}
                className="group focus-visible:ring-ring relative block rounded-full focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-transparent focus-visible:outline-none"
            >
                <Avatar name={name} src={shown} size="xl" />
                <ChangeOverlay />
            </button>
        </div>
    );
}

/**
 * The invitation to change the picture, lying over it.
 *
 * Hidden until the circle is hovered or focused, so the picture is seen
 * unobstructed the rest of the time — but always reachable from the keyboard,
 * since focus brings it up exactly as hovering does.
 */
function ChangeOverlay() {
    return (
        <span className="pointer-events-none absolute inset-0 grid place-items-center gap-0.5 rounded-full bg-black/55 text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">
            <svg
                className="size-6"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                strokeWidth="1.75"
                strokeLinecap="round"
                strokeLinejoin="round"
                aria-hidden="true"
            >
                <path d="M3 8.5A1.5 1.5 0 0 1 4.5 7h2.3a1 1 0 0 0 .83-.45l.74-1.1A1 1 0 0 1 9.2 5h5.6a1 1 0 0 1 .83.45l.74 1.1a1 1 0 0 0 .83.45h2.3A1.5 1.5 0 0 1 21 8.5v9a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.5Z" />
                <circle cx="12" cy="12.5" r="3.25" />
            </svg>
        </span>
    );
}
