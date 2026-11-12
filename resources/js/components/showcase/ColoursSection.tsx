import { Section, Specimen } from './Section';

/** One named colour: a swatch, its class name, and what it is for. */
const COLOURS = [
    { name: 'primary', swatch: 'bg-primary', use: 'Main actions: Save, Add fees, links.' },
    {
        name: 'secondary',
        swatch: 'bg-secondary ring-1 ring-secondary-line ring-inset',
        use: 'Second-tier buttons: Copy, Apply, Cancel. Text on it: secondary-foreground.',
    },
    {
        name: 'accent',
        swatch: 'bg-accent',
        use: 'Something fresh or just changed, such as a count of new items. Text on it: accent-foreground.',
    },
    {
        name: 'accent-soft',
        swatch: 'bg-accent-soft ring-1 ring-border ring-inset',
        use: 'Behind a row that just moved. Words on it: accent-ink.',
    },
    { name: 'tertiary', swatch: 'bg-tertiary', use: 'Charts and reports only. Never a status.' },
];

/**
 * The scheme's named colours, so a screen can be checked against them.
 * Ocean uses a square palette: primary cyan, then violet, coral and green,
 * a quarter turn apart on the colour wheel.
 */
export function ColoursSection() {
    return (
        <Section
            id="colours"
            title="Colours"
            description="The named colours every screen uses. Never a fixed Tailwind colour, so dark mode and the scheme follow."
        >
            <Specimen name="Palette" note="Ocean's square: cyan, violet, coral and green">
                <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    {COLOURS.map((colour) => (
                        <li key={colour.name} className="flex items-start gap-3">
                            <span className={`size-10 shrink-0 rounded-lg ${colour.swatch}`} />
                            <span className="min-w-0 text-sm">
                                <code className="text-foreground font-semibold">{colour.name}</code>
                                <span className="text-muted-foreground block text-xs">
                                    {colour.use}
                                </span>
                            </span>
                        </li>
                    ))}
                </ul>
            </Specimen>

            <Specimen name="In use" note="how the four sit together">
                <div className="flex flex-wrap items-center gap-2">
                    <span className="bg-primary text-primary-foreground rounded-lg px-3 py-1.5 text-sm font-medium">
                        Save
                    </span>
                    <span className="bg-secondary text-secondary-foreground ring-secondary-line rounded-lg px-3 py-1.5 text-sm font-medium ring-1 ring-inset">
                        Copy from another level
                    </span>
                    <span className="bg-accent text-accent-foreground rounded-full px-2 text-xs font-semibold">
                        2 new
                    </span>
                    <span className="bg-accent-soft text-accent-ink rounded-md px-2 py-1 text-xs font-medium">
                        Moved to the top
                    </span>
                    <span className="bg-tertiary h-2 w-16 rounded-full" />
                </div>
            </Specimen>
        </Section>
    );
}
