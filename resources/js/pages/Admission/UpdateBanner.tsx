import { Alert } from '@/components/ui';
import type { UpdateOf } from './types';

/**
 * Above the form when a family is changing an application the school sent
 * back: which application, and what the school asked for.
 */
export function UpdateBanner({ update }: { update: UpdateOf }) {
    return (
        <div className="mb-5">
            <Alert tone="warning" title={`Changing application ${update.reference}`}>
                {update.note && (
                    <>
                        <span className="block">The school wrote:</span>
                        <span className="mt-1 block whitespace-pre-line">{update.note}</span>
                    </>
                )}
                <span className="mt-2 block">
                    Your earlier answers are filled in. Change what the school asked for, then send
                    your changes. The school year cannot be changed.{' '}
                    <a href={update.statusUrl} className="font-medium underline">
                        Back to the status page
                    </a>
                </span>
            </Alert>
        </div>
    );
}
