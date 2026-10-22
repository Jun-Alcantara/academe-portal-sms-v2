import { Alert } from '@/components/ui';

/**
 * Why the order of grade levels matters, said the same way in the setup
 * wizard and on the Grade levels screen after it.
 *
 * The screen after setup also names the grade students graduate from, which
 * the wizard leaves out because its list is still being written.
 */
export function GradeOrderNote({ graduatingGrade }: { graduatingGrade?: string | null }) {
    return (
        <Alert tone="info" title="Lowest at the top">
            The order of the groups, and of the levels inside them, is how the system works out a
            student&rsquo;s next grade level, across groups as well as within one. The very last
            level is where they graduate.
            {graduatingGrade && <> Right now that is {graduatingGrade}.</>}
        </Alert>
    );
}
