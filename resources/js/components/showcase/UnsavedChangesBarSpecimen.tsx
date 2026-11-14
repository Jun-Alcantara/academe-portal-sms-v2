import { useState } from 'react';
import { Button, nudgeUnsavedChangesBar, UnsavedChangesBar } from '@/components/ui';
import { Specimen } from './Section';

/** The bar floats over the whole screen, so it is shown only on request here. */
export function UnsavedChangesBarSpecimen() {
    const [shown, setShown] = useState(false);

    return (
        <Specimen
            name="UnsavedChangesBar"
            note="slides up at the bottom of the screen while a page holds unsaved changes: a coloured icon, a line saying so, then Discard and Save. Leaving the page shakes it instead of asking in a pop-up. hint changes the small line, and children add another button before Save, such as Save as draft on the admission form. Press the button to see it; Discard or Save hides it"
        >
            <div className="flex gap-2">
                <Button variant="secondary" onClick={() => setShown(! shown)}>
                    {shown ? 'Hide the bar' : 'Show the bar'}
                </Button>
                {shown && (
                    <Button variant="secondary" onClick={() => nudgeUnsavedChangesBar()}>
                        Try to leave
                    </Button>
                )}
            </div>

            {shown && (
                <UnsavedChangesBar
                    saveLabel="Save 1 new, 2 changes"
                    onSave={() => setShown(false)}
                    onDiscard={() => setShown(false)}
                />
            )}
        </Specimen>
    );
}
