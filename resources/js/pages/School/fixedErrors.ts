/**
 * The errors still standing once a row has been edited: each field named in
 * `fixed` as now holding something usable loses its error at once, rather
 * than staying red until the next save. A red field that has already been
 * put right reads as "still wrong", and people stop there.
 *
 * Errors are keyed the way Laravel keys them, e.g. "categories.2.name", so
 * `prefix` is the row's part ("categories.2") and the keys of `fixed` are the
 * rest ("name", "grade_levels.0.name").
 */
export function withoutFixed(
    errors: Record<string, string>,
    prefix: string,
    fixed: Record<string, boolean>,
): Record<string, string> {
    const cleared = Object.entries(fixed)
        .filter(([, isFixed]) => isFixed)
        .map(([field]) => `${prefix}.${field}`);

    if (!cleared.some((key) => key in errors)) {
        return errors;
    }

    return Object.fromEntries(Object.entries(errors).filter(([key]) => !cleared.includes(key)));
}
