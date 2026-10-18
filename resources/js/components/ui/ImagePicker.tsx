import { useEffect, useRef, useState } from 'react';
import { Button } from './Button';
import { Modal } from './Modal';

interface ImagePickerProps {
    /** Unique on the page, because the full-size view is addressed by it. */
    id: string;
    /** The image already saved, shown until a new one is picked. */
    currentUrl: string;
    /** The file picked, or null when the person undoes their choice. */
    onChange: (file: File | null) => void;
    /** What this picture is, for the alt text and the full-size view. */
    label: string;
    accept?: string;
    hasError?: boolean;
}

/**
 * Picking a picture, when the picture matters.
 *
 * A browser's own file input shows a path and nothing else, which is no use
 * at all for choosing a logo: the only question worth answering is "does this
 * look right", and that needs the picture, large, before anything is saved.
 *
 * So: a big preview of what is actually in force, replaced the moment a new
 * file is picked, clickable for a full-size look, and undoable without
 * reloading the page. Files can also be dropped on it.
 */
export function ImagePicker({
    id,
    currentUrl,
    onChange,
    label,
    accept = 'image/png,image/jpeg',
    hasError = false,
}: ImagePickerProps) {
    const input = useRef<HTMLInputElement>(null);
    const [picked, setPicked] = useState<File | null>(null);
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);

    /*
     * A blob URL holds the file in memory until it is let go, so each one is
     * released as soon as it stops being the one on screen, including when
     * the page is left part-way through choosing.
     */
    useEffect(() => {
        if (picked === null) {
            setPreviewUrl(null);

            return;
        }

        const url = URL.createObjectURL(picked);
        setPreviewUrl(url);

        return () => URL.revokeObjectURL(url);
    }, [picked]);

    const choose = (file: File | null) => {
        setPicked(file);
        onChange(file);
    };

    const shownUrl = previewUrl ?? currentUrl;

    return (
        <div className="flex flex-wrap items-start gap-4">
            <button
                type="button"
                data-hs-overlay={`#${id}-full`}
                aria-label={`${label}: see it full size`}
                onDragOver={(event) => event.preventDefault()}
                onDrop={(event) => {
                    event.preventDefault();
                    const file = event.dataTransfer.files[0];
                    if (file?.type.startsWith('image/')) {
                        choose(file);
                    }
                }}
                className={`bg-muted focus-visible:ring-ring grid size-28 shrink-0 place-items-center overflow-hidden rounded-xl ring-1 ring-inset focus-visible:ring-2 focus-visible:outline-none ${
                    hasError ? 'ring-destructive' : 'ring-surface-line'
                }`}
            >
                {/* Contained, not cropped. A logo with a square badge and a
                    long wordmark are both common, and filling the box would
                    cut one of them in half. */}
                <img src={shownUrl} alt={label} className="size-full object-contain p-2" />
            </button>

            <div className="min-w-0">
                <input
                    ref={input}
                    id={id}
                    type="file"
                    accept={accept}
                    className="sr-only"
                    onChange={(event) => choose(event.target.files?.[0] ?? null)}
                />

                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        variant="secondary"
                        size="sm"
                        onClick={() => input.current?.click()}
                    >
                        {picked === null ? 'Choose a picture' : 'Choose a different one'}
                    </Button>

                    {picked !== null && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => {
                                choose(null);
                                // Without this the same file picked twice in
                                // a row fires no change event at all.
                                if (input.current) {
                                    input.current.value = '';
                                }
                            }}
                        >
                            Undo
                        </Button>
                    )}
                </div>

                <p className="text-muted-foreground mt-2 truncate text-xs">
                    {picked === null
                        ? 'Click the picture to see it full size, or drop a new one on it.'
                        : `${picked.name} is not saved until you continue.`}
                </p>
            </div>

            <FullSizeView
                id={`${id}-full`}
                label={label}
                url={shownUrl}
                caption={picked === null ? 'The picture in use now.' : picked.name}
            />
        </div>
    );
}

/**
 * The picture on its own, as large as the screen allows.
 *
 * A wide panel is enough for almost anything a school uploads; the link out
 * is there for the rest, and for anyone who wants to save it.
 */
function FullSizeView({
    id,
    label,
    url,
    caption,
}: {
    id: string;
    label: string;
    url: string;
    caption: string;
}) {
    return (
        <Modal
            id={id}
            title={label}
            width="wide"
            description={caption}
            footer={
                <Button
                    variant="secondary"
                    size="sm"
                    onClick={() => window.open(url, '_blank', 'noopener')}
                >
                    Open in a new tab
                </Button>
            }
        >
            <div className="bg-muted grid max-h-[70vh] place-items-center overflow-auto rounded-lg p-4">
                <img src={url} alt={label} className="max-w-full" />
            </div>
        </Modal>
    );
}
