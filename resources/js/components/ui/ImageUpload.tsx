import { useEffect, useRef, useState } from 'react';
import { Button } from './Button';

interface ImageUploadProps {
    /** Given to the hidden file input, so a Field's label points at it. */
    id: string;
    /** The file chosen so far, or null. Held by whoever owns the form. */
    file: File | null;
    onChange: (file: File | null) => void;
    /** What this picture is, for the alt text. */
    label: string;
    accept?: string;
    hasError?: boolean;
}

/**
 * Picking a picture for something that has none yet, such as a new school's logo.
 *
 * An empty dashed box says "nothing here yet" without a word, and fills with
 * the chosen picture straight away so it can be checked before saving.
 * ImagePicker is the one to use when a saved picture is being replaced.
 */
export function ImageUpload({
    id,
    file,
    onChange,
    label,
    accept = 'image/png,image/jpeg',
    hasError = false,
}: ImageUploadProps) {
    const input = useRef<HTMLInputElement>(null);
    const [previewUrl, setPreviewUrl] = useState<string | null>(null);

    /* A blob URL holds the file in memory until it is let go. */
    useEffect(() => {
        if (file === null) {
            setPreviewUrl(null);

            return;
        }

        const url = URL.createObjectURL(file);
        setPreviewUrl(url);

        return () => URL.revokeObjectURL(url);
    }, [file]);

    /* Without clearing the input, the same file chosen twice in a row fires
       no change event, so removing and re-picking it would do nothing. */
    const choose = (picked: File | null) => {
        if (input.current) {
            input.current.value = '';
        }

        onChange(picked);
    };

    const ring = hasError ? 'border-destructive' : 'border-muted-foreground-2';

    return (
        <div className="flex flex-wrap items-center gap-4">
            <input
                ref={input}
                id={id}
                type="file"
                accept={accept}
                className="sr-only"
                onChange={(event) => choose(event.target.files?.[0] ?? null)}
            />

            <div
                className={`bg-surface grid size-20 shrink-0 place-items-center overflow-hidden rounded-xl border-2 border-dashed ${ring}`}
            >
                {previewUrl ? (
                    <img src={previewUrl} alt={label} className="size-full object-contain p-1.5" />
                ) : (
                    <PictureIcon />
                )}
            </div>

            <div className="flex flex-wrap gap-2">
                <Button type="button" size="sm" onClick={() => input.current?.click()}>
                    <UploadIcon />
                    {file === null ? 'Upload image' : 'Choose another'}
                </Button>
                <Button
                    type="button"
                    size="sm"
                    variant="ghost-destructive"
                    disabled={file === null}
                    onClick={() => choose(null)}
                >
                    Remove
                </Button>
            </div>
        </div>
    );
}

function PictureIcon() {
    return (
        <svg
            className="text-muted-foreground-2 size-7"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.5"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <rect x="3" y="3" width="18" height="18" rx="2" />
            <circle cx="9" cy="9" r="2" />
            <path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21" />
        </svg>
    );
}

function UploadIcon() {
    return (
        <svg
            className="size-3.5"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
            <path d="m17 8-5-5-5 5" />
            <path d="M12 3v12" />
        </svg>
    );
}
