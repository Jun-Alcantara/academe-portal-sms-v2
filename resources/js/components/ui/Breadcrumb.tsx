export interface Crumb {
    label: string;
    href?: string;
}

/** The trail showing where you are, e.g. Students → Grade 7 → Maria Santos. */
export function Breadcrumb({ crumbs }: { crumbs: Crumb[] }) {
    return (
        <nav aria-label="Breadcrumb">
            <ol className="flex flex-wrap items-center gap-x-1.5 text-sm">
                {crumbs.map((crumb, index) => {
                    const isLast = index === crumbs.length - 1;

                    return (
                        <li key={crumb.label} className="flex items-center gap-x-1.5">
                            {isLast || !crumb.href ? (
                                <span
                                    className={isLast ? 'text-foreground font-medium' : 'text-muted-foreground'}
                                    aria-current={isLast ? 'page' : undefined}
                                >
                                    {crumb.label}
                                </span>
                            ) : (
                                <a
                                    href={crumb.href}
                                    className="text-muted-foreground hover:text-foreground transition-colors"
                                >
                                    {crumb.label}
                                </a>
                            )}

                            {!isLast && (
                                <span className="text-muted-foreground-2" aria-hidden="true">
                                    /
                                </span>
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
