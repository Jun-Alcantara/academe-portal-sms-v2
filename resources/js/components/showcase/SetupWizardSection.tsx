import { useState } from 'react';
import {
    GradeLadder,
    GradeLevelPicker,
    IdCardPreview,
    Input,
    PictureChoice,
    SpotIllustration,
    TermRibbon,
    YearTimeline,
} from '@/components/ui';
import { Row, Section, Specimen } from './Section';
import { TermPlannerSpecimen } from './TermPlannerSpecimen';

const K12 = [
    { name: 'Kindergarten', levels: ['Kinder'] },
    { name: 'Elementary', levels: ['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'] },
    { name: 'Junior High School', levels: ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10'] },
    { name: 'Senior High School', levels: ['Grade 11', 'Grade 12'] },
];

const YEAR = {
    startsOn: '2026-06-08',
    endsOn: '2027-04-09',
    rows: [
        {
            name: 'Quarters',
            terms: [
                { name: 'Q1', starts_on: '2026-06-08', ends_on: '2026-08-21' },
                { name: 'Q2', starts_on: '2026-08-24', ends_on: '2026-11-06' },
                { name: 'Q3', starts_on: '2026-11-09', ends_on: '2027-01-29' },
                { name: 'Q4', starts_on: '2027-02-01', ends_on: '2027-04-09' },
            ],
        },
        {
            name: 'Semesters',
            terms: [
                { name: '1st Semester', starts_on: '2026-06-08', ends_on: '2026-10-30' },
                { name: '2nd Semester', starts_on: '2026-11-09', ends_on: '2027-04-09' },
            ],
        },
    ],
};

const PICTURES = ['school-details', 'starting-point', 'terms', 'grade-levels', 'school-year', 'sections', 'finish'];

/**
 * The pieces the setup wizard is drawn with: pictures for each step, the
 * sample ID, the big choice cards and the drawings of terms, grades and the
 * year.
 */
export function SetupWizardSection() {
    const [prefix, setPrefix] = useState('SCC');
    const [start, setStart] = useState<'template' | 'scratch'>('template');

    return (
        <Section
            id="setup-wizard"
            title="Setting up a school"
            description="Pictures and drawings that make the setup wizard quick to read and pleasant to fill in."
        >
            <Specimen name="SpotIllustration" note="one per step of setup, decoration only; sizes sm and md">
                <Row>
                    {PICTURES.map((picture) => (
                        <SpotIllustration key={picture} src={`/images/setup/${picture}.svg`} />
                    ))}
                    <SpotIllustration src="/images/setup/terms.svg" size="sm" />
                </Row>
            </Specimen>

            <Specimen name="IdCardPreview" note="type a school code and the sample number follows; an empty code shows question marks">
                <div className="flex flex-wrap items-start gap-4">
                    <div className="w-40">
                        <Input aria-label="School code" value={prefix} onChange={(event) => setPrefix(event.target.value)} />
                    </div>
                    <IdCardPreview schoolName="Shining Christian Colleges" prefix={prefix} logoUrl="" year={2026} />
                    <IdCardPreview schoolName="" prefix="" logoUrl="" year={2026} />
                </div>
            </Specimen>

            <Specimen name="PictureChoice" note="a group of big either-or cards; the picked one has a strong ring. Arrow keys move between them">
                <div className="space-y-3">
                    <PictureChoice
                        id="sc-template"
                        name="sc-start"
                        title="Use the Philippine K-12 setup"
                        badge="Recommended"
                        description="Terms and all 13 grade levels, filled in and in order."
                        illustration="/images/setup/starting-point.svg"
                        checked={start === 'template'}
                        onChange={() => setStart('template')}
                    >
                        <GradeLadder groups={K12} size="sm" />
                    </PictureChoice>
                    <PictureChoice
                        id="sc-scratch"
                        name="sc-start"
                        title="Build my own"
                        description="Type your own terms and grade levels."
                        checked={start === 'scratch'}
                        onChange={() => setStart('scratch')}
                    />
                </div>
            </Specimen>

            <Specimen name="TermRibbon" note="equal slices; drawn to scale with lengths; blank names and an empty set">
                <div className="space-y-3">
                    <TermRibbon label="Quarters" terms={['Q1', 'Q2', 'Q3', 'Q4']} />
                    <TermRibbon label="Semesters" terms={['1st Semester', '2nd Semester']} lengths={[145, 152]} />
                    <TermRibbon label="New set" terms={['Q1', '']} />
                    <TermRibbon label="Empty" terms={[]} />
                </div>
            </Specimen>

            <Specimen name="GradeLadder" note="md with group names and ranges; sm is the picture alone; one group; nothing yet">
                <div className="space-y-6">
                    <GradeLadder groups={K12} />
                    <GradeLadder groups={K12} size="sm" />
                    <GradeLadder groups={[{ name: 'Elementary', levels: ['Grade 1', 'Grade 2', 'Grade 3'] }]} />
                    <GradeLadder groups={[{ name: '', levels: [] }]} />
                </div>
            </Specimen>

            <Specimen
                name="GradeLevelPicker"
                note="grade levels to pick one from, grouped by education level with the ladder's shades; a tile can carry a note (here Grade 1 already has fees of its own). Click one to see what was picked"
            >
                <GradeLevelPickerSpecimen />
            </Specimen>

            <Specimen name="TermPlanner" note="the year as a planning sheet, weekdays only: drag a term's start or end (pull apart for a break, push to move the next term), or focus it and use the arrow keys; no dates yet">
                <TermPlannerSpecimen />
            </Specimen>

            <Specimen name="YearTimeline" note="each set of terms as a row of blocks where its dates fall; hover a block for its length in weeks; no dates yet">
                <div className="space-y-6">
                    <YearTimeline {...YEAR} />
                    <YearTimeline startsOn="" endsOn="" rows={YEAR.rows} />
                </div>
            </Specimen>

        </Section>
    );
}

/** The picker with something to show for a click. */
function GradeLevelPickerSpecimen() {
    const [picked, setPicked] = useState<string | null>(null);
    let id = 0;
    const groups = K12.map((group) => ({
        key: group.name,
        name: group.name,
        levels: group.levels.map((name) => ({
            id: ++id,
            name,
            note: name === 'Grade 1' ? 'Has its own fees' : undefined,
        })),
    }));
    const names = new Map(groups.flatMap((group) => group.levels.map((level) => [level.id, level.name])));

    return (
        <div className="max-w-lg space-y-3">
            <GradeLevelPicker groups={groups} onPick={(levelId) => setPicked(names.get(levelId) ?? null)} />
            <p className="text-muted-foreground text-xs">Picked: {picked ?? 'nothing yet'}</p>
        </div>
    );
}
