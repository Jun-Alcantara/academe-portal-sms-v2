import { Card } from '@/components/ui';

export interface StudentDocument {
    key: string;
    /** The question on the form the file answered, e.g. "PSA Birth Certificate". */
    label: string;
    /** Null when nothing was sent for this question. */
    name: string | null;
    /** Null for staff who may not review applicants: they see the list, not the files. */
    url: string | null;
}

/**
 * The files the family sent with the application, under the question each
 * one answered. A file opens in a new tab through a link made fresh on the
 * click, the same way the applicant's page opens it.
 */
export function DocumentsTab({
    documents,
    canOpen,
}: {
    documents: StudentDocument[];
    canOpen: boolean;
}) {
    return (
        <Card
            title="Documents"
            description={
                canOpen || documents.length === 0
                    ? undefined
                    : 'Opening a file needs the Review applicants permission.'
            }
        >
            {documents.length === 0 ? (
                <p className="text-muted-foreground text-sm">
                    No documents on file for this student.
                </p>
            ) : (
                <ul className="divide-card-divider -my-2.5 divide-y">
                    {documents.map((document) => (
                        <li key={document.key} className="py-2.5 text-sm">
                            <p className="text-muted-foreground">{document.label}</p>
                            <DocumentName document={document} />
                        </li>
                    ))}
                </ul>
            )}
        </Card>
    );
}

/** The file's name, as a link when it can be opened here. */
function DocumentName({ document }: { document: StudentDocument }) {
    if (document.name === null) {
        return <p className="text-muted-foreground italic">Not sent</p>;
    }

    if (document.url === null) {
        return <p className="text-foreground break-all">{document.name}</p>;
    }

    return (
        <a
            href={document.url}
            target="_blank"
            rel="noopener"
            className="text-primary break-all hover:underline"
        >
            {document.name}
        </a>
    );
}
