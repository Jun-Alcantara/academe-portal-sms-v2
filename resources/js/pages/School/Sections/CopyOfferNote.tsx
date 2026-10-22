import { Alert } from '@/components/ui';
import type { CopyOffer } from './types';

/** Says where the filled-in sections came from and how to trim them. */
export function CopyOfferNote({ offer, yearName }: { offer: CopyOffer; yearName: string }) {
    return (
        <Alert tone="info" title={`Sections copied from ${offer.fromYearName}`}>
            {yearName} has no sections yet, so the ones {offer.fromYearName} runs with are filled in
            below, each with its adviser. Untick any you do not want, change what you like, then
            save. Nothing is made until you save, and {offer.fromYearName} is not changed.
        </Alert>
    );
}
