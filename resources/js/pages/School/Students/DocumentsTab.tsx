import { DetailList } from '@/components/ui';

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
    if (documents.length === 0) {
        return (
            <p className="text-muted-foreground text-sm">No documents on file for this student.</p>
        );
    }

    return (
        <div>
            {!canOpen && (
                <p className="text-muted-foreground mb-3 text-sm">
                    Opening a file needs the Review applicants permission.
                </p>
            )}
            <DetailList
                items={documents.map((document) => ({
                    key: document.key,
                    label: document.label,
                    value: <DocumentName document={document} />,
                }))}
            />
        </div>
    );
}

/** The file's name, as a link when it can be opened here. */
function DocumentName({ document }: { document: StudentDocument }) {
    if (document.name === null) {
        return <span className="text-muted-foreground italic">Not sent</span>;
    }

    if (document.url === null) {
        return <span className="break-all">{document.name}</span>;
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
