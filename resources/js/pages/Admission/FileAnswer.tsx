import { useHttp } from '@inertiajs/react';
import { useState } from 'react';
import { FileAttach } from '@/components/ui';
import { inputId, Wrapped, type AnswerProps } from './answerParts';
import type { Answer, FileAnswer as Attached } from './types';

/** The largest file the server takes, and the kinds; it refuses the rest too. */
const MAX_BYTES = 10 * 1024 * 1024;
const TYPES = ['image/jpeg', 'image/png', 'application/pdf'];

/**
 * A document, uploaded the moment it is chosen.
 *
 * The answer the form keeps is only the server's token for the file, with
 * its name and size to show back. So a send refused for some other answer
 * keeps the file attached, and nothing has to be uploaded again.
 *
 * A file of the wrong kind or too large is refused here before it is sent,
 * and by the server again if it gets there anyway.
 */
export function FileAnswer({ field, value, error, documentsUrl, onChange }: AnswerProps) {
    const http = useHttp<{ field: string; file: File | null }, Attached>({
        field: field.key,
        file: null,
    });
    const [problem, setProblem] = useState<string | null>(null);
    const attached = isAttached(value) ? value : null;

    const choose = (file: File) => {
        setProblem(null);

        if (!TYPES.includes(file.type)) {
            setProblem('Only JPG, PNG and PDF files can be attached.');

            return;
        }

        if (file.size > MAX_BYTES) {
            setProblem('The file is larger than 10MB. Attach a smaller one.');

            return;
        }

        if (documentsUrl === null) {
            return;
        }

        http.transform(() => ({ field: field.key, file }));
        http.post(documentsUrl, {
            onSuccess: (uploaded) => onChange(uploaded),
            onError: (errors) => setProblem(firstError(errors)),
        }).catch(() =>
            setProblem((current) => current ?? 'The file could not be uploaded. Try again.'),
        );
    };

    const shown = problem ?? error;

    return (
        <Wrapped field={field} error={shown}>
            <FileAttach
                id={inputId(field)}
                file={attached}
                progress={http.processing ? (http.progress?.percentage ?? 0) : null}
                hasError={Boolean(shown)}
                disabled={documentsUrl === null}
                onChoose={choose}
                onRemove={() => {
                    setProblem(null);
                    onChange(null);
                }}
            />
        </Wrapped>
    );
}

function isAttached(value: Answer): value is Attached {
    return typeof value === 'object' && value !== null && ('token' in value || 'document_id' in value);
}

function firstError(errors: Record<string, string | string[] | undefined>): string {
    const first = errors.file ?? errors.field ?? Object.values(errors)[0];

    return (
        (Array.isArray(first) ? first[0] : first) ?? 'The file could not be uploaded. Try again.'
    );
}
