import { useRef } from 'react';
import { Button } from './Button';

export interface AttachedFile {
    name: string;
    /** In bytes. */
    size: number;
}

interface FileAttachProps {
    /** Given to the hidden file input, so a Field's label points at it. */
    id: string;
    /** The file attached so far, or null. */
    file: AttachedFile | null;
    onChoose: (file: File) => void;
    onRemove: () => void;
    /** 0 to 100 while a chosen file is on its way; null otherwise. */
    progress?: number | null;
    accept?: string;
    hasError?: boolean;
    disabled?: boolean;
}

/**
 * Attaching one document, such as a birth certificate.
 *
 * Empty, it is a dashed box with one button. Once a file is attached it
 * shows the file's name and size, so the parent can see it is the right
 * one, with Replace and Remove beside it. Nothing here uploads: the chosen
 * file is handed up, and whoever owns the form sends it and reports back.
 */
export function FileAttach({
    id,
    file,
    onChoose,
    onRemove,
    progress = null,
    accept = 'image/jpeg,image/png,application/pdf',
    hasError = false,
    disabled = false,
}: FileAttachProps) {
    const input = useRef<HTMLInputElement>(null);
    const uploading = progress !== null;

    /* Cleared each time, or choosing the same file again after removing it fires nothing. */
    const choose = (picked: File | undefined) => {
        if (input.current) {
            input.current.value = '';
        }

        if (picked) {
            onChoose(picked);
        }
    };

    // Dashed while empty, solid once something is attached; red over both when refused.
    const border = hasError
        ? 'border-destructive border-dashed'
        : file
          ? 'border-table-line border-solid'
          : 'border-muted-foreground-2 border-dashed';

    return (
        <div
            className={`flex min-h-16 flex-wrap items-center gap-3 rounded-xl border-2 px-3 py-2.5 ${border}`}
        >
            <input
                ref={input}
                id={id}
                type="file"
                accept={accept}
                disabled={disabled || uploading}
                className="sr-only"
                onChange={(event) => choose(event.target.files?.[0])}
            />

            <DocumentIcon />

            <div className="min-w-0 grow basis-40">
                {uploading ? (
                    <UploadingBar progress={progress} />
                ) : file ? (
                    <>
                        <p className="text-foreground truncate text-sm font-medium">{file.name}</p>
                        <p className="text-muted-foreground text-xs">{formatSize(file.size)}</p>
                    </>
                ) : (
                    <p className="text-muted-foreground text-sm">No file attached yet.</p>
                )}
            </div>

            <div className="flex shrink-0 gap-2">
                <Button
                    type="button"
                    size="sm"
                    variant={file ? 'secondary' : 'primary'}
                    disabled={disabled || uploading}
                    onClick={() => input.current?.click()}
                >
                    {file ? 'Replace' : 'Choose a file'}
                </Button>
                {file && !uploading && (
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost-destructive"
                        disabled={disabled}
                        onClick={onRemove}
                    >
                        Remove
                    </Button>
                )}
            </div>
        </div>
    );
}

function UploadingBar({ progress }: { progress: number }) {
    return (
        <div role="status" aria-live="polite">
            <p className="text-foreground text-sm">Uploading… {progress}%</p>
            <div className="bg-muted mt-1.5 h-1.5 overflow-hidden rounded-full">
                <div
                    className="bg-primary h-full transition-[width]"
                    style={{ width: `${progress}%` }}
                />
            </div>
        </div>
    );
}

/** "240 KB", "3.4 MB": enough to tell two files apart, not a byte count. */
export function formatSize(bytes: number): string {
    return bytes < 1024 * 1024
        ? `${Math.max(1, Math.round(bytes / 1024))} KB`
        : `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function DocumentIcon() {
    return (
        <svg
            className="text-muted-foreground size-6 shrink-0"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.5"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8Z" />
            <path d="M14 3v5h5" />
            <path d="M9 13h6M9 17h4" />
        </svg>
    );
}
