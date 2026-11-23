import { useState } from 'react';
import { Alert } from '@/components/ui';

type OwedView = 'terms' | 'feeItem';

/** Remembered in this browser once "Don't show again" is pressed. */
const STORAGE_KEY = 'sms.collect-payment-tip';

/*
 * How to pick what is being paid, in each view. Paying only part of
 * something is common at the counter and not obvious from the boxes.
 */
const TIPS: Record<OwedView, string> = {
    terms: 'Tick a term to pay all of it. To pay only part, open the term with the arrow and tick only the fee items being paid, or type a smaller amount beside a fee item.',
    feeItem:
        'Tick a fee item to pay all of it. To pay only part, open the fee item with the arrow and tick only the terms being paid, or type a smaller amount beside a term.',
};

function wasHidden(): boolean {
    try {
        return window.localStorage.getItem(STORAGE_KEY) === 'hidden';
    } catch {
        return false;
    }
}

/**
 * The tip above what a student owes, on how to pay all or part of it.
 *
 * The cross hides it until the page is opened again. "Don't show again"
 * hides it for good in this browser: a cashier who knows the screen
 * should not have to read it every day.
 */
export function CollectTip({ view }: { view: OwedView }) {
    const [hidden, setHidden] = useState(wasHidden);

    if (hidden) {
        return null;
    }

    const hideForGood = () => {
        try {
            window.localStorage.setItem(STORAGE_KEY, 'hidden');
        } catch {
            // Storage refused: it still hides for now.
        }

        setHidden(true);
    };

    return (
        <div className="mb-4">
            <Alert tone="success" title="Tip" icon={<span className="text-3xl leading-none" aria-hidden="true">💡</span>} onDismiss={() => setHidden(true)}>
                <p>{TIPS[view]}</p>
                <button
                    type="button"
                    onClick={hideForGood}
                    className="mt-1.5 rounded text-xs font-semibold underline underline-offset-2 hover:no-underline"
                >
                    Don&rsquo;t show again
                </button>
            </Alert>
        </div>
    );
}
