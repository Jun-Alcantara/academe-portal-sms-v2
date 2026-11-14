/*
 * The look of a button, shared by Button and ButtonLink, so that a link to
 * another screen can wear exactly the same variants and sizes as a button
 * that acts on this one.
 */
export type ButtonVariant =
    | 'primary'
    | 'secondary'
    | 'outline'
    | 'destructive'
    | 'ghost'
    | 'ghost-primary'
    | 'ghost-destructive';

export type ButtonSize = 'sm' | 'md' | 'lg';

/*
 * Weight lives here rather than in the shared classes, so a variant can be
 * heavier than the rest. Two utilities for the same property in one string
 * resolve by stylesheet order, not by the order they are written, which is
 * a quiet way to have a button ignore you.
 */
export const buttonVariants: Record<ButtonVariant, string> = {
    primary:
        'bg-primary text-primary-foreground font-medium hover:bg-primary-hover focus-visible:outline-primary',
    secondary:
        'bg-secondary text-secondary-foreground font-medium ring-1 ring-secondary-line ring-inset hover:bg-secondary-hover focus-visible:outline-primary',
    /*
     * A light button with a hairline round it, for a secondary action
     * sitting beside a primary one that should still win the eye, such as
     * Copy beside Add fees. Secondary is filled and, in some schemes, as
     * dark as primary is bright.
     */
    outline:
        'bg-card text-foreground font-medium ring-1 ring-card-line ring-inset hover:bg-muted-hover focus-visible:outline-primary',
    destructive:
        'bg-destructive text-destructive-foreground font-medium hover:bg-destructive-hover focus-visible:outline-destructive',
    ghost: 'text-foreground font-medium hover:bg-muted-hover focus-visible:outline-primary',

    /*
     * The two quiet ones, for actions that repeat down a list. A filled
     * button on every row shouts over the rows themselves; colour alone is
     * enough to say "add" and "remove" once the glyph is there too.
     *
     * Ghost-primary's words are a shade darker than the primary colour (and
     * a shade lighter in dark mode): plain primary on white is about 3.7:1,
     * too faint for text this small.
     */
    'ghost-primary':
        'text-primary-700 dark:text-primary-300 font-semibold hover:bg-primary/10 focus-visible:outline-primary',
    'ghost-destructive':
        'text-destructive font-medium hover:bg-destructive hover:text-destructive-foreground focus-visible:outline-destructive',
};

export const buttonSizes: Record<ButtonSize, string> = {
    sm: 'px-2.5 py-1.5 text-xs gap-x-1.5',
    md: 'px-3 py-2 text-sm gap-x-2',
    lg: 'px-4 py-2.5 text-sm gap-x-2',
};

export const buttonBase =
    'inline-flex items-center justify-center rounded-lg transition-colors focus-visible:outline-2 focus-visible:outline-offset-2';
