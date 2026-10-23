import { Button, Checkbox, Modal, usePrelineInit } from '@/components/ui';

const NOTICE_ID = 'privacy-notice';

/**
 * The tick a parent gives before sending, that they have read the school's
 * privacy notice. The words "privacy notice" open the notice in a box,
 * since it can be long and most parents only want it on hand, not in the
 * way of the form.
 *
 * The server refuses an application without the tick too.
 */
export function PrivacyConsent({
    schoolName,
    text,
    accepted,
    error,
    onChange,
}: {
    schoolName: string;
    text: string;
    accepted: boolean;
    error?: string;
    onChange: (accepted: boolean) => void;
}) {
    // The box is drawn with the page, after Preline's first look at it.
    usePrelineInit([]);

    return (
        <div className="space-y-2">
            <Checkbox
                id="privacy-accepted"
                label={
                    <>
                        I have read and agree to {schoolName}&rsquo;s{' '}
                        {/* A button inside the label opens the notice without
                            ticking the box: a click on something interactive
                            in a label is that thing's, not the label's. */}
                        <button
                            type="button"
                            className="text-primary focus-visible:outline-primary cursor-pointer font-semibold hover:underline focus-visible:outline-2"
                            data-hs-overlay={`#${NOTICE_ID}`}
                        >
                            privacy notice
                        </button>
                        .
                    </>
                }
                checked={accepted}
                onChange={(event) => onChange(event.target.checked)}
            />

            {error && <p className="text-destructive ps-6.5 text-xs">{error}</p>}

            <Modal
                id={NOTICE_ID}
                title="Privacy notice"
                description={schoolName}
                width="wide"
                footer={
                    <Button variant="secondary" data-hs-overlay={`#${NOTICE_ID}`}>
                        Close
                    </Button>
                }
            >
                <p className="whitespace-pre-line">{text}</p>
            </Modal>
        </div>
    );
}
