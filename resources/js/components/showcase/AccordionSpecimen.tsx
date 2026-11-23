import { useState } from 'react';
import { Accordion, AccordionItem, Badge, Checkbox } from '@/components/ui';
import { Specimen } from './Section';

/**
 * Accordion as the cashier's screen uses it: a tick box on each line that
 * also opens the item, one open from the start, and a settled one with
 * nothing to open.
 */
export function AccordionSpecimen() {
    const [open, setOpen] = useState<string[]>(['q2']);
    const [ticked, setTicked] = useState<string[]>([]);

    const toggle = (key: string) =>
        setOpen((now) => (now.includes(key) ? now.filter((candidate) => candidate !== key) : [...now, key]));

    const tick = (key: string, on: boolean) => {
        setTicked((now) => (on ? [...now, key] : now.filter((candidate) => candidate !== key)));

        if (on && !open.includes(key)) {
            toggle(key);
        }
    };

    return (
        <Specimen
            name="Accordion"
            note="closed, open, and quiet (settled: plain, no arrow). The line can hold its own controls; ticking here opens the item too, and selected outlines it in the scheme's colour"
        >
            <div className="max-w-xl">
                <Accordion label="Payments">
                    <AccordionItem
                        id="demo-q1"
                        open={false}
                        quiet
                        header={
                            <div className="flex items-start justify-between gap-3">
                                <span className="text-sm">1st Payment</span>
                                <Badge tone="success">Paid</Badge>
                            </div>
                        }
                    />
                    {['q2', 'q3'].map((key, index) => (
                        <AccordionItem
                            key={key}
                            id={`demo-${key}`}
                            open={open.includes(key)}
                            selected={ticked.includes(key)}
                            onToggle={() => toggle(key)}
                            toggleLabel={`Show what makes up payment ${index + 2}`}
                            header={
                                <Checkbox
                                    id={`demo-tick-${key}`}
                                    label={index === 0 ? '2nd Payment' : '3rd Payment'}
                                    help={index === 0 ? 'Due Oct 30, 2026' : 'Due Jan 15, 2027'}
                                    checked={ticked.includes(key)}
                                    onChange={(event) => tick(key, event.target.checked)}
                                />
                            }
                        >
                            <p className="text-muted-foreground py-2 text-sm">Tuition ₱5,000.00 · Books ₱1,000.00</p>
                        </AccordionItem>
                    ))}
                </Accordion>
            </div>
        </Specimen>
    );
}
