import type { ReactNode } from 'react';
import { Alert, Button } from '@/components/ui';

/**
 * The bottom of a setup step: anything that went wrong, and the way on.
 *
 * Errors sit above the button rather than beside it, because what stops a
 * step being finished is worth more room than the button that tries.
 */
export function StepActions({
    processing,
    error,
    label = 'Looks right, next',
    children,
}: {
    processing: boolean;
    /** A problem with the step as a whole, rather than with one field. */
    error?: string;
    label?: string;
    /** Anything offered alongside the main action, such as skipping. */
    children?: ReactNode;
}) {
    return (
        <div className="mt-6">
            {error && (
                <div className="mb-4">
                    <Alert tone="error" title={error} />
                </div>
            )}

            <div className="flex flex-wrap items-center gap-3">
                <Button type="submit" disabled={processing}>
                    {processing ? 'Saving…' : label}
                </Button>
                {children}
            </div>
        </div>
    );
}
