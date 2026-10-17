interface PaginationProps {
    page: number;
    pageCount: number;
    /** Total rows across all pages, for the "showing x of y" line. */
    total?: number;
    onPageChange: (page: number) => void;
}

/** Page-by-page controls for a long list. */
export function Pagination({ page, pageCount, total, onPageChange }: PaginationProps) {
    const pages = Array.from({ length: pageCount }, (_, index) => index + 1);

    return (
        <nav
            className="mt-3 flex flex-wrap items-center justify-between gap-3"
            aria-label="Pagination"
        >
            {total !== undefined && (
                <p className="text-muted-foreground text-xs">
                    Page {page} of {pageCount} — {total} in total
                </p>
            )}

            <div className="ms-auto flex items-center gap-1">
                <PageButton
                    label="Previous"
                    disabled={page === 1}
                    onClick={() => onPageChange(page - 1)}
                />
                {pages.map((number) => (
                    <PageButton
                        key={number}
                        label={String(number)}
                        current={number === page}
                        onClick={() => onPageChange(number)}
                    />
                ))}
                <PageButton
                    label="Next"
                    disabled={page === pageCount}
                    onClick={() => onPageChange(page + 1)}
                />
            </div>
        </nav>
    );
}

function PageButton({
    label,
    current,
    disabled,
    onClick,
}: {
    label: string;
    current?: boolean;
    disabled?: boolean;
    onClick: () => void;
}) {
    return (
        <button
            type="button"
            disabled={disabled}
            aria-current={current ? 'page' : undefined}
            onClick={onClick}
            className={[
                'min-w-9 rounded-lg px-2.5 py-1.5 text-sm transition-colors',
                'disabled:pointer-events-none disabled:opacity-40',
                current
                    ? 'bg-primary text-primary-foreground font-medium'
                    : 'text-foreground hover:bg-muted-hover',
            ].join(' ')}
        >
            {label}
        </button>
    );
}
