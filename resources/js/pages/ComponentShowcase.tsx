import { Head } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { AccessSection } from '@/components/showcase/AccessSection';
import { AccordionSpecimen } from '@/components/showcase/AccordionSpecimen';
import { ColoursSection } from '@/components/showcase/ColoursSection';
import { GettingStartedSection } from '@/components/showcase/GettingStartedSection';
import { SetupWizardSection } from '@/components/showcase/SetupWizardSection';
import { Row, Section, Specimen } from '@/components/showcase/Section';
import { ThemeControls } from '@/components/showcase/ThemeControls';
import { TimelineSpecimen } from '@/components/showcase/TimelineSpecimen';
import { UnsavedChangesBarSpecimen } from '@/components/showcase/UnsavedChangesBarSpecimen';
import {
    Alert,
    AmountList,
    AppShell,
    WarningStrip,
    Badge,
    Breadcrumb,
    Button,
    ButtonGroup,
    ButtonLink,
    Card,
    CardSection,
    Checkbox,
    DateEntry,
    DateInput,
    DatePicker,
    dayAfter,
    MoneyInput,
    PercentInput,
    PriceCards,
    PriceGrid,
    formatPeso,
    DateRangePicker,
    DetailList,
    Divider,
    Drawer,
    Dropdown,
    Field,
    FileInput,
    FilterBar,
    FloatingActions,
    ImagePicker,
    ImageUpload,
    FileAttach,
    type AttachedFile,
    Input,
    PasswordInput,
    SearchInput,
    MasterDetail,
    MasterDetailEmpty,
    MasterDetailPane,
    Modal,
    Pagination,
    Radio,
    ReorderableList,
    SearchableSelect,
    Select,
    SideMenu,
    StatusDot,
    Switch,
    Table,
    Tabs,
    TagsInput,
    Textarea,
    ToastStack,
    Topbar,
    Tooltip,
    usePrelineInit,
    WizardProgress,
    WizardStepList,
    type Column,
    type PriceGridColumn,
    type PriceGridPayment,
    type PriceGridRow,
    type ToastMessage,
} from '@/components/ui';

const GROUPS = [
    { id: 'colours', label: 'Colours' },
    { id: 'buttons', label: 'Buttons' },
    { id: 'form-fields', label: 'Form fields' },
    { id: 'tables', label: 'Tables and lists' },
    { id: 'dialogs', label: 'Pop-up boxes' },
    { id: 'navigation', label: 'Navigation' },
    { id: 'messages', label: 'Messages' },
    { id: 'containers', label: 'Containers' },
    { id: 'layout', label: 'Page layout' },
    { id: 'step-by-step', label: 'Step by step' },
    { id: 'access', label: 'People and access' },
    { id: 'setup-wizard', label: 'Setting up a school' },
    { id: 'getting-started', label: 'Getting started' },
];

/* The list the reorder demo is working on. Grade levels, because getting
   those into order is the real job this was built for. */
const DEMO_LEVELS = ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10'];

/* What a master-detail is for: a handful of groups that each hold a few
   items, where nesting one card inside another would read as clutter. */
const DEMO_TERM_SETS = [
    { name: 'Quarters', terms: ['Q1', 'Q2', 'Q3', 'Q4'] },
    { name: 'Semesters', terms: ['1st Semester', '2nd Semester'] },
];

/* Every state a wizard's progress has: finished and still reachable, the one
   being worked on, and the ones not yet earned. */
const DEMO_WIZARD_STEPS = [
    { label: 'School details', number: 1, done: true, current: false, url: '#step-by-step' },
    { label: 'Starting point', number: 2, done: true, current: false, url: '#step-by-step' },
    { label: 'Terms', number: 3, done: false, current: true, url: '#step-by-step' },
    { label: 'Grade levels', number: 4, done: false, current: false, url: null },
    { label: 'School year', number: 5, done: false, current: false, url: null },
];

/* The same steps with what WizardStepList shows beside each: a picture and a line about it. */
const DEMO_WIZARD_STEPS_DESCRIBED = DEMO_WIZARD_STEPS.map((step, index) => ({
    ...step,
    illustration: `/images/setup/${['school-details', 'starting-point', 'terms', 'grade-levels', 'school-year'][index]}.svg`,
    description: [
        "Check your school's name, code and logo.",
        'Start from a ready-made setup, or build your own.',
        'Name the terms your school teaches in.',
        'List the grade levels you teach, lowest to highest.',
        'Set this school year and the dates of its terms.',
    ][index],
}));

/* The menu the layout demo further down is built from. Icons matter here:
   they are all that is left of an item once the menu is narrowed to a rail. */
const DEMO_MENU = [
    {
        label: 'Overview',
        items: [{ label: 'Dashboard', href: '#demo-dashboard', icon: <HomeIcon /> }],
    },
    {
        label: 'Admission',
        items: [
            { label: 'Applicants', href: '#demo-applicants', count: 12, icon: <InboxIcon /> },
            { label: 'Students', href: '#demo-students', icon: <PeopleIcon /> },
        ],
    },
];

/*
 * Placeholder names, the local equivalent of "John Doe". No real student,
 * guardian or payment record appears on this page, and nothing here is saved.
 */
interface SampleRow {
    id: string;
    name: string;
    level: string;
    status: 'Enrolled' | 'Pending' | 'Overdue';
    balance: string;
}

const SAMPLE_ROWS: SampleRow[] = [
    { id: 'a', name: 'Juan Dela Cruz', level: 'Grade 7', status: 'Enrolled', balance: '0.00' },
    { id: 'b', name: 'Maria Santos', level: 'Grade 9', status: 'Pending', balance: '3,500.00' },
    {
        id: 'c',
        name: 'Jose Protacio Rizal Mercado y Alonso Realonda',
        level: 'Grade 12 (Science, Technology, Engineering and Mathematics)',
        status: 'Overdue',
        balance: '12,750.00',
    },
];

/* Long enough that scanning it is worse than typing, which is the point. */
const SECTIONS = [
    { value: 'g7-rizal', label: 'Grade 7, Rizal', hint: 'Adviser: Mrs. Reyes · 38 of 40' },
    { value: 'g7-bonifacio', label: 'Grade 7, Bonifacio', hint: 'Adviser: Mr. Cruz · 40 of 40' },
    { value: 'g7-mabini', label: 'Grade 7, Mabini', hint: 'Adviser: Ms. Lim · 31 of 40' },
    { value: 'g8-luna', label: 'Grade 8, Luna', hint: 'Adviser: Mr. Tan · 36 of 40' },
    { value: 'g8-aguinaldo', label: 'Grade 8, Aguinaldo', hint: 'Adviser: Mrs. Garcia · 39 of 40' },
    { value: 'g9-silang', label: 'Grade 9, Silang', hint: 'Adviser: Ms. Ramos · 29 of 40' },
    { value: 'g9-jacinto', label: 'Grade 9, Jacinto', hint: 'Adviser: Mr. Dizon · 33 of 40' },
    { value: 'g10-malvar', label: 'Grade 10, Malvar', hint: 'Adviser: Mrs. Santos · 37 of 40' },
    { value: 'g10-dagohoy', label: 'Grade 10, Dagohoy', hint: 'Adviser: Mr. Flores · 35 of 40' },
    { value: 'g11-stem-a', label: 'Grade 11, STEM A', hint: 'Adviser: Ms. Navarro · 28 of 35' },
    { value: 'g11-abm-a', label: 'Grade 11, ABM A', hint: 'Adviser: Mr. Ocampo · 30 of 35' },
    { value: 'g12-stem-a', label: 'Grade 12, STEM A', hint: 'Adviser: Mrs. Villanueva · 32 of 35' },
];

/**
 * A schedule of fees, as PriceGrid draws one: what a grade level pays
 * for, priced against each way of paying. The rows are a list the school
 * built. A grade level that does not pay for something has no row for
 * it, rather than an empty one.
 */
const PRICE_ROWS: PriceGridRow[] = [
    { key: 'tuition', label: 'Tuition', groupKey: 'tuition' },
    // Taken in full at enrollment, so it is part of the total and no
    // part of a monthly payment.
    {
        key: 'books',
        label: 'Books',
        note: 'Miscellaneous · Paid on enrollment',
        groupKey: 'books',
        splitAcrossPayments: false,
    },
    // One thing in two sizes: the name is written once and merged down
    // the column, and the sizes tell the rows apart.
    { key: 'uniform-m', label: 'Uniform', option: 'Medium', groupKey: 'uniform' },
    { key: 'uniform-l', label: 'Uniform', option: 'Large', groupKey: 'uniform' },
];

/** A plan's payments, with the day each falls due in the year shown. */
function demoPayments(names: string[], dates: (string | null)[]): PriceGridPayment[] {
    return names.map((name, at) => ({ key: name, label: name, dueOn: dates[at] ?? null }));
}

const PRICE_COLUMNS: PriceGridColumn[] = [
    // Paid in full, so nothing is worked out per payment for it.
    { key: 'cash', label: 'Cash' },
    {
        key: 'quarterly',
        label: 'Quarterly',
        payments: demoPayments(
            ['Q1', 'Q2', 'Q3', 'Q4'],
            ['2026-06-15', '2026-08-15', '2026-10-15', '2027-01-15'],
        ),
    },
    {
        key: 'monthly',
        label: 'Monthly',
        // The last one has no date yet, which is what an unfinished year
        // looks like rather than an error.
        payments: demoPayments(
            ['Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec', 'Jan', 'Feb', 'Mar'],
            [
                '2026-06-15',
                '2026-07-15',
                '2026-08-15',
                '2026-09-15',
                '2026-10-15',
                '2026-11-15',
                '2026-12-15',
                '2027-01-15',
                '2027-02-15',
            ],
        ),
    },
];

/**
 * Whole centavos, keyed row then column. A key that is missing is a cell
 * nothing is charged for, which is why Books has no cash price here and
 * the cash total is the smaller one.
 */
const PRICES: Record<string, Record<string, number>> = {
    tuition: { cash: 1900000, quarterly: 2000000, monthly: 2100000 },
    books: { quarterly: 300000, monthly: 300000 },
    'uniform-m': { cash: 70000, quarterly: 70000, monthly: 75000 },
    'uniform-l': { cash: 100000, quarterly: 100000, monthly: 105000 },
};

/** The same table with nothing left blank, for the read-only specimen. */
const FULL_PRICES: Record<string, Record<string, number>> = {
    ...PRICES,
    books: { cash: 300000, quarterly: 300000, monthly: 300000 },
};

/** Puts one price into a grid, or takes it out again when it is cleared. */
function withPrice(
    grid: Record<string, Record<string, number>>,
    rowKey: string,
    columnKey: string,
    centavos: number | null,
): Record<string, Record<string, number>> {
    const row = { ...(grid[rowKey] ?? {}) };

    if (centavos === null) {
        delete row[columnKey];
    } else {
        row[columnKey] = centavos;
    }

    return { ...grid, [rowKey]: row };
}

const COLUMNS: Column<SampleRow>[] = [
    { key: 'name', header: 'Name', cell: (row) => row.name },
    { key: 'level', header: 'Grade level', cell: (row) => row.level },
    {
        key: 'status',
        header: 'Status',
        align: 'center',
        cell: (row) => (
            <Badge
                tone={
                    row.status === 'Enrolled'
                        ? 'success'
                        : row.status === 'Overdue'
                          ? 'error'
                          : 'warning'
                }
            >
                {row.status}
            </Badge>
        ),
    },
    { key: 'balance', header: 'Balance', cell: (row) => row.balance, numeric: true },
];

export default function ComponentShowcase() {
    usePrelineInit();

    const [page, setPage] = useState(1);
    const [newLogo, setNewLogo] = useState<File | null>(null);
    const [attached, setAttached] = useState<AttachedFile | null>(null);
    const [levels, setLevels] = useState(DEMO_LEVELS);
    const [termSet, setTermSet] = useState(DEMO_TERM_SETS[0].name);
    const [day, setDay] = useState('');
    // Whole centavos, the way every amount in SMS v2 is kept.
    const [price, setPrice] = useState(55050);
    const [percent, setPercent] = useState<number | null>(1250);
    const [grid, setGrid] = useState(PRICES);
    const [blankGrid, setBlankGrid] = useState<Record<string, Record<string, number>>>({});
    const [dropped, setDropped] = useState<string[]>([]);
    const [upfrontRows, setUpfrontRows] = useState<string[]>(['books']);
    const [pickedPlan, setPickedPlan] = useState<string | null>(null);
    const [span, setSpan] = useState({ start: '', end: '' });
    const [entry, setEntry] = useState({
        start: '2027-06-08',
        startProblem: '',
        end: '',
        endProblem: '',
        below: '2027-06-08',
        belowProblem: '',
    });
    const [toasts, setToasts] = useState<ToastMessage[]>([]);

    /*
     * A stand-in for a slow server, so the search below behaves like the real
     * thing will. Typing puts the table body into its loading state for a
     * moment; the headings, the filter bar and the pagination never move,
     * which is the point worth seeing.
     */
    const [search, setSearch] = useState('');
    const [rows, setRows] = useState(SAMPLE_ROWS);
    const [searching, setSearching] = useState(false);
    const isFirstRender = useRef(true);

    useEffect(() => {
        // Nothing to fetch before anyone has typed.
        if (isFirstRender.current) {
            isFirstRender.current = false;
            return;
        }

        setSearching(true);

        const request = window.setTimeout(() => {
            const needle = search.trim().toLowerCase();

            setRows(
                needle
                    ? SAMPLE_ROWS.filter((row) =>
                          `${row.name} ${row.level} ${row.status}`.toLowerCase().includes(needle),
                      )
                    : SAMPLE_ROWS,
            );
            setSearching(false);
        }, 900);

        // Typing again before it lands throws the old request away, the way a
        // real one would be cancelled.
        return () => window.clearTimeout(request);
    }, [search]);

    const expireToast = useCallback(
        (id: number) => setToasts((current) => current.filter((toast) => toast.id !== id)),
        [],
    );

    // Which item the layout demo is showing as the current one.
    const [demoPage, setDemoPage] = useState('#demo-dashboard');

    const addToast = (tone: ToastMessage['tone'], text: string) =>
        setToasts((current) => [...current, { id: Date.now(), tone, text }]);

    return (
        <>
            <Head title="Component showcase" />

            <div className="bg-background text-foreground min-h-full">
                <header className="bg-card border-border sticky top-0 z-30 border-b">
                    <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
                        <div>
                            <h1 className="text-foreground text-base font-semibold">
                                SMS v2 · Component showcase
                            </h1>
                            <p className="text-muted-foreground text-xs">
                                Every screen is built from what is on this page.
                            </p>
                        </div>
                        <ThemeControls />
                    </div>

                    <nav
                        className="border-border mx-auto flex max-w-6xl gap-1 overflow-x-auto border-t px-4 py-2 lg:hidden"
                        aria-label="Groups"
                    >
                        {GROUPS.map((group) => (
                            <a
                                key={group.id}
                                href={`#${group.id}`}
                                className="text-muted-foreground hover:bg-muted-hover hover:text-foreground shrink-0 rounded-lg px-2.5 py-1 text-xs transition-colors"
                            >
                                {group.label}
                            </a>
                        ))}
                    </nav>
                </header>

                <div className="mx-auto flex max-w-6xl gap-8 px-4 py-8">
                    <aside className="hidden w-48 shrink-0 lg:block">
                        <nav className="sticky top-28" aria-label="Groups">
                            <p className="text-muted-foreground mb-2 px-3 text-xs font-semibold tracking-wide uppercase">
                                Groups
                            </p>
                            {GROUPS.map((group) => (
                                <a
                                    key={group.id}
                                    href={`#${group.id}`}
                                    className="text-muted-foreground hover:bg-muted-hover hover:text-foreground block rounded-lg px-3 py-1.5 text-sm transition-colors"
                                >
                                    {group.label}
                                </a>
                            ))}
                        </nav>
                    </aside>

                    <main className="min-w-0 grow space-y-14">
                        <Alert tone="info" title="Sample data only">
                            Every name, amount and status below is made up. Nothing on this page is
                            saved, and no real student, guardian or payment record appears here.
                        </Alert>

                        <ColoursSection />

                        <Section
                            id="buttons"
                            title="Buttons"
                            description="The things people click to make something happen."
                        >
                            <Specimen
                                name="Button"
                                note="variant: primary | secondary | outline | destructive | ghost | ghost-primary | ghost-destructive"
                            >
                                <Row>
                                    <Button>Save changes</Button>
                                    <Button variant="secondary">Cancel</Button>
                                    <Button variant="outline">Copy from another level</Button>
                                    <Button variant="destructive">Delete applicant</Button>
                                    <Button variant="ghost">Skip</Button>
                                </Row>
                            </Specimen>

                            <Specimen
                                name="Button"
                                note="the quiet pair, for actions that repeat down a list, because a filled button on every row shouts over the rows themselves"
                            >
                                <Row>
                                    <Button variant="ghost-primary">Add a term</Button>
                                    <Button variant="ghost-destructive">Remove this set</Button>
                                </Row>
                            </Specimen>

                            <Specimen name="Button" note="size: sm | md | lg">
                                <Row>
                                    <Button size="sm">Small</Button>
                                    <Button size="md">Medium</Button>
                                    <Button size="lg">Large</Button>
                                </Row>
                            </Specimen>

                            <Specimen
                                name="Button"
                                note="states: normal, waiting for something to finish, unavailable"
                            >
                                <Row>
                                    <Button>Record payment</Button>
                                    <Button loading>Recording</Button>
                                    <Button disabled>Unavailable</Button>
                                    <Button variant="secondary" disabled>
                                        Unavailable
                                    </Button>
                                </Row>
                            </Specimen>

                            <Specimen
                                name="ButtonLink"
                                note="a link to another screen that looks like a Button, in the same variants and sizes"
                            >
                                <Row>
                                    <ButtonLink href="#buttons">Set up fees</ButtonLink>
                                    <ButtonLink href="#buttons" variant="ghost-primary" size="sm">
                                        Add discount types
                                    </ButtonLink>
                                    <ButtonLink href="#buttons" variant="ghost" size="sm">
                                        Open
                                    </ButtonLink>
                                </Row>
                            </Specimen>

                            <Specimen name="Button" note="iconOnly: always give it an aria-label">
                                <Row>
                                    <Button iconOnly aria-label="Edit">
                                        <PencilIcon />
                                    </Button>
                                    <Button iconOnly variant="secondary" aria-label="Edit">
                                        <PencilIcon />
                                    </Button>
                                    <Button iconOnly variant="ghost" aria-label="Edit">
                                        <PencilIcon />
                                    </Button>
                                </Row>
                            </Specimen>

                            <Specimen name="ButtonGroup">
                                <ButtonGroup>
                                    <Button variant="secondary">List</Button>
                                    <Button variant="secondary">Grid</Button>
                                    <Button variant="secondary">Calendar</Button>
                                </ButtonGroup>
                            </Specimen>

                            <Specimen
                                name="ButtonGroup"
                                note="outline, small: quieter actions beside a primary one"
                            >
                                <Row>
                                    <ButtonGroup>
                                        <Button variant="outline" size="sm">
                                            Apply these fees to all Elementary
                                        </Button>
                                        <Button variant="outline" size="sm">
                                            Copy from another level
                                        </Button>
                                    </ButtonGroup>
                                    <Button size="sm">Add fees</Button>
                                </Row>
                            </Specimen>

                            <Specimen
                                name="FloatingActions"
                                note="scroll the box: the bar floats at the bottom, then settles below the content at the end"
                            >
                                <div className="border-border h-56 overflow-y-auto rounded-lg border p-4">
                                    <div className="text-muted-foreground mb-4 space-y-3 text-sm">
                                        {Array.from({ length: 12 }, (_, line) => (
                                            <p key={line}>Question {line + 1} of the form.</p>
                                        ))}
                                    </div>
                                    <FloatingActions>
                                        <Button>Save</Button>
                                        <Button variant="secondary">Save as draft</Button>
                                    </FloatingActions>
                                </div>
                            </Specimen>

                            <UnsavedChangesBarSpecimen />

                            <Specimen
                                name="Button"
                                note="holding far more text than it should. The label wraps, the layout holds"
                            >
                                <Button variant="secondary">
                                    Approve this applicant and create the guardian account, then send
                                    the invitation email
                                </Button>
                            </Specimen>
                        </Section>

                        <Section
                            id="form-fields"
                            title="Form fields"
                            description="Everything people type into or choose from. Each sits inside a Field, which supplies the label, help text and error message."
                        >
                            <Specimen
                                name="Field + Input"
                                note="normal, with help text, in error, unavailable"
                            >
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="First name" htmlFor="f-first" required>
                                        <Input id="f-first" defaultValue="Juan" />
                                    </Field>

                                    <Field
                                        label="Learner Reference Number"
                                        htmlFor="f-lrn"
                                        help="Twelve digits, from the student's last school."
                                    >
                                        <Input id="f-lrn" />
                                    </Field>

                                    <Field
                                        label="Guardian email"
                                        htmlFor="f-email"
                                        error="That email is already used by another account."
                                        required
                                    >
                                        <Input
                                            id="f-email"
                                            hasError
                                            defaultValue="maria@example.com"
                                        />
                                    </Field>

                                    <Field
                                        label="Student number"
                                        htmlFor="f-number"
                                        help="Created on approval."
                                    >
                                        <Input id="f-number" disabled defaultValue="SJ-2026-0001" />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen
                                name="Field, side layout"
                                note="label in a column on the left, for a short form in a narrow card. Stacks on a phone"
                            >
                                <div className="space-y-4">
                                    <Field
                                        label="School name"
                                        htmlFor="f-side-name"
                                        layout="side"
                                        required
                                    >
                                        <Input id="f-side-name" />
                                    </Field>

                                    <Field
                                        label="School prefix"
                                        htmlFor="f-side-prefix"
                                        layout="side"
                                        error="That prefix is already used by another school."
                                        required
                                    >
                                        <Input id="f-side-prefix" hasError defaultValue="SJ" />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen name="Field + Textarea">
                                <Field
                                    label="Reason for declining"
                                    htmlFor="f-reason"
                                    help="The parent sees this in their email."
                                >
                                    <Textarea
                                        id="f-reason"
                                        placeholder="Explain what was missing…"
                                    />
                                </Field>
                            </Specimen>

                            <Specimen name="Field + Select">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Payment plan" htmlFor="f-plan" required>
                                        <Select
                                            id="f-plan"
                                            defaultValue=""
                                            placeholder="Choose a plan"
                                            options={[
                                                { value: 'cash', label: 'Cash: ₱22,000' },
                                                { value: 'quarterly', label: 'Quarterly: ₱23,000' },
                                                { value: 'monthly', label: 'Monthly: ₱24,000' },
                                            ]}
                                        />
                                    </Field>

                                    <Field
                                        label="Section"
                                        htmlFor="f-section"
                                        error="Pick a section before enrolling."
                                    >
                                        <Select
                                            id="f-section"
                                            hasError
                                            defaultValue=""
                                            placeholder="Choose a section"
                                            options={[
                                                { value: 'rizal', label: 'Grade 7, Rizal' },
                                                { value: 'bonifacio', label: 'Grade 7, Bonifacio' },
                                            ]}
                                        />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen
                                name="Field + SearchableSelect"
                                note="for lists too long to scan, so type to narrow it down"
                            >
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        label="Section"
                                        htmlFor="f-section-search"
                                        help="Twelve sections across every grade level."
                                        required
                                    >
                                        <SearchableSelect
                                            id="f-section-search"
                                            options={SECTIONS}
                                            placeholder="Choose a section"
                                            searchPlaceholder="Search by section or adviser…"
                                            emptyMessage="No section matches that."
                                        />
                                    </Field>

                                    <Field
                                        label="Section"
                                        htmlFor="f-section-search-error"
                                        error="Pick a section before enrolling."
                                    >
                                        <SearchableSelect
                                            id="f-section-search-error"
                                            options={SECTIONS}
                                            placeholder="Choose a section"
                                            hasError
                                        />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen
                                name="TagsInput"
                                note="Preline's tags select. Enter or a comma makes a chip, Backspace takes the last, pasting a comma list makes several"
                            >
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <TagsInput
                                        aria-label="Grade 1 section names"
                                        defaultValues={['Rosal', 'Sampaguita']}
                                        placeholder="Type a name, then Enter"
                                        onChange={() => {}}
                                    />
                                    <TagsInput
                                        aria-label="Grade 2 section names"
                                        defaultValues={[]}
                                        placeholder="Type a name, then Enter"
                                        hasError
                                        onChange={() => {}}
                                    />
                                </div>
                            </Specimen>

                            <Specimen
                                name="Checkbox, Radio"
                                note="size=&quot;sm&quot;: for a choice offered inside something else, such as picking a size within a price list"
                            >
                                <div className="space-y-2">
                                    <Radio
                                        size="sm"
                                        id="sm-radio-small"
                                        name="sm-size"
                                        label="Small"
                                        defaultChecked
                                    />
                                    <Radio size="sm" id="sm-radio-medium" name="sm-size" label="Medium" />
                                    <Checkbox size="sm" id="sm-check" label="Also charge for this" />
                                </div>
                            </Specimen>

                            <Specimen name="Checkbox, Radio, Switch">
                                <div className="grid gap-6 sm:grid-cols-3">
                                    <div className="space-y-2.5">
                                        <Checkbox
                                            id="c-esc"
                                            label="PEAC ESC grantee"
                                            help="Shows the government aid form."
                                            defaultChecked
                                        />
                                        <Checkbox id="c-sibling" label="Has a sibling enrolled" />
                                        <Checkbox id="c-locked" label="Unavailable" disabled />
                                        <Checkbox
                                            id="c-centred"
                                            label="align center"
                                            help="The box sits midway down both lines."
                                            align="center"
                                        />
                                    </div>

                                    <div className="space-y-2.5">
                                        <Radio
                                            id="r-new"
                                            name="student-type"
                                            label="New student"
                                            defaultChecked
                                        />
                                        <Radio
                                            id="r-returning"
                                            name="student-type"
                                            label="Returning student"
                                        />
                                        <Radio
                                            id="r-transfer"
                                            name="student-type"
                                            label="Transferee"
                                        />
                                    </div>

                                    <div className="space-y-3">
                                        <Switch
                                            id="s-admission"
                                            label="Admission open"
                                            help="Parents can submit the form."
                                            defaultChecked
                                        />
                                        <Switch id="s-multi" label="Allow several discounts" />
                                    </div>
                                </div>
                            </Specimen>

                            <Specimen name="DateInput, FileInput">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Birthdate" htmlFor="f-birth" required>
                                        <DateInput id="f-birth" />
                                    </Field>

                                    <Field
                                        label="PSA birth certificate"
                                        htmlFor="f-file"
                                        help="JPG, PNG or PDF, up to 10MB."
                                    >
                                        <FileInput id="f-file" />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen
                                name="SearchInput"
                                note="fullWidth: takes the whole row instead of stopping at a comfortable width, for a search that is the page's main job"
                            >
                                <SearchInput
                                    fullWidth
                                    aria-label="Search students"
                                    placeholder="Name or student number"
                                />
                            </Specimen>

                            <Specimen name="PasswordInput">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field label="Password" htmlFor="f-password" required>
                                        <PasswordInput
                                            id="f-password"
                                            autoComplete="off"
                                            defaultValue="correct horse"
                                        />
                                    </Field>

                                    <Field
                                        label="Password"
                                        htmlFor="f-password-error"
                                        error="That password is too short."
                                        required
                                    >
                                        <PasswordInput
                                            id="f-password-error"
                                            autoComplete="off"
                                            defaultValue="abc"
                                            hasError
                                        />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen
                                name="MoneyInput"
                                note="shows and takes pesos, gives back whole centavos. Every amount in SMS v2 is stored as centavos, because pesos written as decimals drift by a fraction of a centavo when added or split"
                            >
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        label="Price"
                                        htmlFor="showcase-price"
                                        help={`${price} centavos, ${formatPeso(price)}`}
                                    >
                                        <MoneyInput
                                            id="showcase-price"
                                            valueCentavos={price}
                                            onChange={setPrice}
                                        />
                                    </Field>

                                    <Field
                                        label="Refused"
                                        htmlFor="showcase-price-error"
                                        error="Give every option a price."
                                    >
                                        <MoneyInput
                                            id="showcase-price-error"
                                            valueCentavos={0}
                                            hasError
                                            onChange={() => {}}
                                        />
                                    </Field>

                                    <Field label="Nothing to charge" htmlFor="showcase-price-zero">
                                        <MoneyInput
                                            id="showcase-price-zero"
                                            valueCentavos={0}
                                            onChange={() => {}}
                                        />
                                    </Field>

                                    <Field label="Cannot be changed" htmlFor="showcase-price-off">
                                        <MoneyInput
                                            id="showcase-price-off"
                                            valueCentavos={120000}
                                            disabled
                                            onChange={() => {}}
                                        />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen
                                name="PercentInput"
                                note="shows and takes a percentage, gives back basis points (50% is 5000), so a percentage of a price is whole-number arithmetic like everything else to do with money"
                            >
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        label="Discount"
                                        htmlFor="showcase-percent"
                                        help={percent === null ? 'Empty' : `${percent} basis points`}
                                    >
                                        <PercentInput
                                            id="showcase-percent"
                                            valueBasisPoints={percent}
                                            onChange={setPercent}
                                        />
                                    </Field>

                                    <Field
                                        label="Refused"
                                        htmlFor="showcase-percent-error"
                                        error="A percentage can be no more than 100%."
                                    >
                                        <PercentInput
                                            id="showcase-percent-error"
                                            valueBasisPoints={15000}
                                            hasError
                                            onChange={() => {}}
                                        />
                                    </Field>

                                    <Field label="Not filled in yet" htmlFor="showcase-percent-empty">
                                        <PercentInput
                                            id="showcase-percent-empty"
                                            valueBasisPoints={null}
                                            onChange={() => {}}
                                        />
                                    </Field>

                                    <Field label="Cannot be changed" htmlFor="showcase-percent-off">
                                        <PercentInput
                                            id="showcase-percent-off"
                                            valueBasisPoints={5000}
                                            disabled
                                            onChange={() => {}}
                                        />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen
                                name="DatePicker"
                                note="our own calendar rather than the browser's, which looks different in every browser and cannot be styled"
                            >
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        label="First day"
                                        htmlFor="showcase-day"
                                        help={day === '' ? 'Nothing picked yet.' : `Picked ${day}.`}
                                    >
                                        <DatePicker
                                            id="showcase-day"
                                            value={day}
                                            onChange={setDay}
                                        />
                                    </Field>

                                    <Field
                                        label="Refused"
                                        htmlFor="showcase-day-error"
                                        error="Pick a day."
                                    >
                                        <DatePicker
                                            id="showcase-day-error"
                                            value=""
                                            hasError
                                            onChange={() => {}}
                                        />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen
                                name="DateEntry"
                                note="a date that can be typed as well as picked. It reads June 08, 2027 at rest and turns into the browser's own date box: type each part, or use the arrow keys (left and right pick the part, up and down change it); leaving it checks the date. readableBelow keeps 06/08/2027 in the box and spells the date out under it"
                            >
                                <div className="grid gap-4 sm:grid-cols-3">
                                    <Field
                                        label="SY Start"
                                        htmlFor="showcase-entry-start"
                                        error={entry.startProblem}
                                        help={entry.start === '' ? 'Nothing yet.' : `Holds ${entry.start}.`}
                                    >
                                        <DateEntry
                                            id="showcase-entry-start"
                                            value={entry.start}
                                            hasError={entry.startProblem !== ''}
                                            onChange={(start, problem) =>
                                                setEntry({ ...entry, start, startProblem: problem ?? '' })
                                            }
                                        />
                                    </Field>

                                    <Field
                                        label="SY End, after SY Start"
                                        htmlFor="showcase-entry-end"
                                        error={entry.endProblem}
                                        help={entry.end === '' ? 'Nothing yet.' : `Holds ${entry.end}.`}
                                    >
                                        <DateEntry
                                            id="showcase-entry-end"
                                            value={entry.end}
                                            min={entry.start === '' ? undefined : dayAfter(entry.start)}
                                            hasError={entry.endProblem !== ''}
                                            onChange={(end, problem) =>
                                                setEntry({ ...entry, end, endProblem: problem ?? '' })
                                            }
                                        />
                                    </Field>

                                    <Field
                                        label="Refused"
                                        htmlFor="showcase-entry-error"
                                        error="Check the year: it needs four digits."
                                    >
                                        <DateEntry id="showcase-entry-error" value="" hasError onChange={() => {}} />
                                    </Field>

                                    <Field
                                        label="readableBelow"
                                        htmlFor="showcase-entry-below"
                                        error={entry.belowProblem}
                                    >
                                        <DateEntry
                                            id="showcase-entry-below"
                                            value={entry.below}
                                            hasError={entry.belowProblem !== ''}
                                            readableBelow
                                            onChange={(below, problem) =>
                                                setEntry({ ...entry, below, belowProblem: problem ?? '' })
                                            }
                                        />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen
                                name="DateRangePicker"
                                note="for the things that genuinely are a span, such as a school year or a term. Two separate fields let someone save an end before its start; a span cannot be drawn backwards"
                            >
                                <Field
                                    label="Runs from"
                                    htmlFor="showcase-span"
                                    help={
                                        span.start === ''
                                            ? 'Nothing picked yet.'
                                            : `Picked ${span.start} to ${span.end}.`
                                    }
                                >
                                    <DateRangePicker
                                        id="showcase-span"
                                        start={span.start}
                                        end={span.end}
                                        placeholder="Pick the first and last day"
                                        onChange={(start, end) => setSpan({ start, end })}
                                    />
                                </Field>
                            </Specimen>

                            <Specimen
                                name="ImagePicker"
                                note="click the picture for a full-size look, or drop a new one on it, because a path in a box says nothing about whether a logo is right"
                            >
                                <Field
                                    label="Logo"
                                    htmlFor="showcase-logo"
                                    help="PNG or JPG, up to 3 MB."
                                >
                                    <ImagePicker
                                        id="showcase-logo"
                                        currentUrl="/favicon.ico"
                                        label="A school's logo"
                                        onChange={() => {}}
                                    />
                                </Field>
                            </Specimen>

                            <Specimen
                                name="ImageUpload"
                                note="for a picture that does not exist yet, such as a new school's logo. Empty, then filled with what was chosen"
                            >
                                <Field
                                    label="Logo"
                                    htmlFor="showcase-new-logo"
                                    help="PNG or JPG, up to 3 MB."
                                >
                                    <ImageUpload
                                        id="showcase-new-logo"
                                        file={newLogo}
                                        label="A school's logo"
                                        onChange={setNewLogo}
                                    />
                                </Field>
                            </Specimen>

                            <Specimen name="ImageUpload" note="refused">
                                <Field
                                    label="Logo"
                                    htmlFor="showcase-new-logo-error"
                                    error="The logo is required."
                                >
                                    <ImageUpload
                                        id="showcase-new-logo-error"
                                        file={null}
                                        label="A school's logo"
                                        hasError
                                        onChange={() => {}}
                                    />
                                </Field>
                            </Specimen>

                            <Specimen
                                name="FileAttach"
                                note="one document, such as a birth certificate: empty, then the file's name and size with Replace and Remove. Choose a file to see it"
                            >
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        label="PSA Birth Certificate"
                                        htmlFor="showcase-attach"
                                        help="JPG, PNG or PDF, up to 10MB."
                                        required
                                    >
                                        <FileAttach
                                            id="showcase-attach"
                                            file={attached}
                                            onChoose={(file) => setAttached({ name: file.name, size: file.size })}
                                            onRemove={() => setAttached(null)}
                                        />
                                    </Field>
                                    <Field label="Report Card" htmlFor="showcase-attach-uploading">
                                        <FileAttach
                                            id="showcase-attach-uploading"
                                            file={null}
                                            progress={45}
                                            onChoose={() => {}}
                                            onRemove={() => {}}
                                        />
                                    </Field>
                                    <Field
                                        label="Good Moral Certificate"
                                        htmlFor="showcase-attach-done"
                                    >
                                        <FileAttach
                                            id="showcase-attach-done"
                                            file={{ name: 'good-moral-2026.pdf', size: 482_000 }}
                                            onChoose={() => {}}
                                            onRemove={() => {}}
                                        />
                                    </Field>
                                    <Field
                                        label="Medical Certificate"
                                        htmlFor="showcase-attach-error"
                                        error="Only JPG, PNG and PDF files can be attached."
                                    >
                                        <FileAttach
                                            id="showcase-attach-error"
                                            file={null}
                                            hasError
                                            onChoose={() => {}}
                                            onRemove={() => {}}
                                        />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen name="ImagePicker" note="refused, e.g. a file over the limit">
                                <Field
                                    label="Logo"
                                    htmlFor="showcase-logo-error"
                                    error="That file is larger than 3 MB."
                                >
                                    <ImagePicker
                                        id="showcase-logo-error"
                                        currentUrl="/favicon.ico"
                                        label="A school's logo"
                                        hasError
                                        onChange={() => {}}
                                    />
                                </Field>
                            </Specimen>
                        </Section>

                        <Section
                            id="tables"
                            title="Tables and lists"
                            description="How rows of records are shown, narrowed down and paged through."
                        >
                            <Specimen
                                name="Table with a FilterBar + Pagination"
                                note="search and filters sit inside the table's card. Type in Search: only the rows reload, everything around them holds still"
                            >
                                <Table
                                    toolbar={
                                        <FilterBar>
                                            <SearchInput
                                                aria-label="Search students"
                                                value={search}
                                                onChange={(event) => setSearch(event.target.value)}
                                                placeholder="Try: grade 9, maria, overdue"
                                            />
                                            <div className="w-44">
                                                <Select
                                                    aria-label="Status"
                                                    defaultValue=""
                                                    placeholder="Any status"
                                                    options={[
                                                        { value: 'enrolled', label: 'Enrolled' },
                                                        { value: 'pending', label: 'Pending' },
                                                        { value: 'overdue', label: 'Overdue' },
                                                    ]}
                                                />
                                            </div>
                                            <Button
                                                variant="secondary"
                                                onClick={() => setSearch('')}
                                            >
                                                Clear
                                            </Button>
                                        </FilterBar>
                                    }
                                    columns={COLUMNS}
                                    rows={rows}
                                    rowKey={(row) => row.id}
                                    loading={searching}
                                    loadingLabel="Searching…"
                                    empty={`No student matches “${search}”.`}
                                />

                                <Pagination
                                    page={page}
                                    pageCount={4}
                                    total={97}
                                    onPageChange={setPage}
                                />
                            </Specimen>

                            <Specimen name="Table" note="waiting for rows to arrive">
                                <Table
                                    columns={COLUMNS}
                                    rows={[]}
                                    rowKey={(row) => row.id}
                                    loading
                                />
                            </Specimen>

                            <Specimen name="Table" note="nothing to show">
                                <Table
                                    columns={COLUMNS}
                                    rows={[]}
                                    rowKey={(row) => row.id}
                                    empty="No applicants are waiting for review."
                                />
                            </Specimen>

                            <Specimen
                                name="CardSection"
                                note="several titled parts in one card rather than cards inside a card, so every heading and every value starts on the same edge. A hairline between parts; aside is a quiet note on the right of a heading."
                            >
                                <Card>
                                    <div className="space-y-5">
                                        <CardSection title="Fees" aside="Quarterly · Unpaid">
                                            <AmountList
                                                lines={[
                                                    { key: 'tuition', label: 'Tuition', amount: '₱20,000.00' },
                                                    {
                                                        key: 'books',
                                                        label: 'Books',
                                                        note: 'Due at enrollment',
                                                        amount: '₱3,000.00',
                                                    },
                                                ]}
                                                total={{ label: 'Total', amount: '₱23,000.00' }}
                                            />
                                        </CardSection>
                                        <CardSection title="Student Information">
                                            <DetailList
                                                items={[
                                                    { key: 'fn', label: 'First Name', value: 'Juan' },
                                                    { key: 'ln', label: 'Last Name', value: 'Santos' },
                                                ]}
                                            />
                                        </CardSection>
                                    </div>
                                </Card>
                            </Specimen>

                            <Specimen
                                name="DetailList"
                                note="questions and answers read down a page, e.g. one application. A blank answer reads as Not given."
                            >
                                <Card title="Student Information">
                                    <DetailList
                                        items={[
                                            { key: 'fn', label: 'First Name', value: 'Juan' },
                                            { key: 'mi', label: 'Middle Name', value: null },
                                            { key: 'ln', label: 'Last Name', value: 'Santos' },
                                            {
                                                key: 'birthdate',
                                                label: 'Birthdate',
                                                value: 'May 17, 2014',
                                            },
                                            {
                                                key: 'psa',
                                                label: 'PSA Birth Certificate',
                                                value: (
                                                    <a
                                                        href="#"
                                                        className="text-primary hover:underline"
                                                    >
                                                        birth-certificate.pdf
                                                    </a>
                                                ),
                                            },
                                        ]}
                                    />
                                </Card>
                            </Specimen>

                            <Specimen
                                name="AmountList"
                                note="things and what each comes to, read down like a bill, with a total under a rule. Amounts arrive already written out. Here, one student's fees: each item with what its discount took off, and when the payments fall."
                            >
                                <div className="grid gap-4 md:grid-cols-2">
                                    <Card title="What they owe">
                                        <AmountList
                                            lines={[
                                                {
                                                    key: 'tuition',
                                                    label: 'Tuition',
                                                    note: '₱20,000.00 less Employee ₱5,000.00, Scholar ₱7,500.00',
                                                    amount: '₱7,500.00',
                                                },
                                                {
                                                    key: 'books',
                                                    label: 'Books',
                                                    note: 'Due at enrollment',
                                                    amount: '₱3,000.00',
                                                },
                                                {
                                                    key: 'uniform',
                                                    label: 'Uniform (Medium)',
                                                    amount: '₱550.00',
                                                },
                                            ]}
                                            total={{ label: 'Total', amount: '₱11,050.00' }}
                                        />
                                    </Card>
                                    <Card title="When it falls due">
                                        <AmountList
                                            lines={[
                                                {
                                                    key: 0,
                                                    label: 'Due at enrollment',
                                                    note: 'Jun 1, 2026',
                                                    amount: '₱3,000.00',
                                                },
                                                {
                                                    key: 1,
                                                    label: 'Q1',
                                                    note: 'Aug 1, 2026',
                                                    amount: '₱4,025.00',
                                                },
                                                {
                                                    key: 2,
                                                    label: 'Q2',
                                                    note: 'Nov 1, 2026',
                                                    amount: '₱4,025.00',
                                                },
                                            ]}
                                            total={{ label: 'Total', amount: '₱11,050.00' }}
                                        />
                                    </Card>
                                </div>
                            </Specimen>

                            <Specimen name="AmountList" note="nothing to list yet">
                                <Card title="What they owe">
                                    <AmountList lines={[]} empty="No fees until the student is enrolled." />
                                </Card>
                            </Specimen>

                            <TimelineSpecimen />

                            <Specimen
                                name="PriceGrid"
                                note="partly filled, and Uniform comes in sizes: one row per size, the name merged down the column. Each heading says how many payments the plan splits into, and the total says what one of those works out at. Books is taken at enrollment rather than spread, so it stays out of that per-payment figure. Books is also not charged on cash at all, so that box is blank. Totals are added up on every render, never stored."
                            >
                                <PriceGrid
                                    rows={PRICE_ROWS}
                                    columns={PRICE_COLUMNS}
                                    rowHeader="Pays for"
                                    priceAt={(row, column) => grid[row]?.[column] ?? null}
                                    onChange={(row, column, centavos) =>
                                        setGrid(withPrice(grid, row, column, centavos))
                                    }
                                />
                            </Specimen>

                            <Specimen
                                name="PriceGrid"
                                note="onSplitChange: a Paid on enrollment tick under each name, set per grade level. Tick Tuition and it drops out of the per-payment figures; every size of Uniform is ticked together. Tuition is locked: a fee set for the whole education level, so its prices read as text, its tick cannot change and it has no remove button."
                            >
                                <PriceGrid
                                    rows={PRICE_ROWS.map((row) => ({
                                        ...row,
                                        note:
                                            row.key === 'books'
                                                ? 'Miscellaneous'
                                                : row.key === 'tuition'
                                                  ? 'Set for all Elementary'
                                                  : row.note,
                                        locked: row.key === 'tuition',
                                        splitAcrossPayments: ! upfrontRows.includes(row.key),
                                    }))}
                                    columns={PRICE_COLUMNS}
                                    rowHeader="Pays for"
                                    priceAt={(row, column) => grid[row]?.[column] ?? null}
                                    onChange={(row, column, centavos) =>
                                        setGrid(withPrice(grid, row, column, centavos))
                                    }
                                    onSplitChange={(keys, split) =>
                                        setUpfrontRows(
                                            split
                                                ? upfrontRows.filter((key) => ! keys.includes(key))
                                                : [...upfrontRows, ...keys],
                                        )
                                    }
                                />
                            </Specimen>

                            <Specimen
                                name="PriceGrid"
                                note="onRemoveRow: rows can be taken off the list entirely, which is different from pricing them at nothing. Nothing priced yet, so every total is nothing."
                            >
                                <PriceGrid
                                    rows={PRICE_ROWS.filter((row) => ! dropped.includes(row.key))}
                                    columns={PRICE_COLUMNS}
                                    rowHeader="Pays for"
                                    priceAt={(row, column) => blankGrid[row]?.[column] ?? null}
                                    onChange={(row, column, centavos) =>
                                        setBlankGrid(withPrice(blankGrid, row, column, centavos))
                                    }
                                    onRemoveRow={(row) => setDropped([...dropped, row])}
                                />
                            </Specimen>

                            <Specimen
                                name="PriceGrid"
                                note="nothing on the list, for a grade level nobody has said pays for anything yet"
                            >
                                <PriceGrid
                                    rows={[]}
                                    columns={PRICE_COLUMNS}
                                    rowHeader="Pays for"
                                    priceAt={() => null}
                                    onChange={() => {}}
                                />
                            </Specimen>

                            <Specimen
                                name="PriceGrid"
                                note="readOnly: filled in, and not to be changed here"
                            >
                                <PriceGrid
                                    readOnly
                                    rows={PRICE_ROWS}
                                    columns={PRICE_COLUMNS}
                                    rowHeader="Pays for"
                                    priceAt={(row, column) => FULL_PRICES[row]?.[column] ?? null}
                                    onChange={() => {}}
                                />
                            </Specimen>

                            <Specimen
                                name="PriceCards"
                                note="the same price list laid out the way a pricing page is, with the ways of paying side by side, each headed by what it comes to. Books is not charged on cash, so that column simply does not list it and says so at the foot. Belongs in a wide Modal, which is where the schedule of fees shows it."
                            >
                                <PriceCards
                                    rows={PRICE_ROWS}
                                    columns={PRICE_COLUMNS}
                                    priceAt={(row, column) => PRICES[row]?.[column] ?? null}
                                />
                            </Specimen>

                            <Specimen
                                name="PriceCards"
                                note="with pick: each way of paying can be chosen, as a family does on the admission form. The chosen one is tinted and its button says so."
                            >
                                <PriceCards
                                    rows={PRICE_ROWS}
                                    columns={PRICE_COLUMNS}
                                    priceAt={(row, column) => PRICES[row]?.[column] ?? null}
                                    pick={{ selected: pickedPlan, onPick: setPickedPlan }}
                                />
                            </Specimen>

                            <Specimen
                                name="PriceCards"
                                note="with chosen: the sizes were picked before the plans, as the admission form asks for them, so every way of paying shows one exact price and no size picker of its own."
                            >
                                <PriceCards
                                    rows={PRICE_ROWS}
                                    columns={PRICE_COLUMNS}
                                    priceAt={(row, column) => PRICES[row]?.[column] ?? null}
                                    chosen={{ uniform: 'uniform-l' }}
                                />
                            </Specimen>

                            <Specimen name="PriceCards" note="nothing on the list yet">
                                <PriceCards
                                    rows={[]}
                                    columns={PRICE_COLUMNS}
                                    priceAt={() => null}
                                    empty="Grade 1 pays for nothing yet."
                                />
                            </Specimen>
                        </Section>

                        <Section
                            id="dialogs"
                            title="Pop-up boxes"
                            description="Things that appear over the screen. All three are driven by Preline's own JavaScript."
                        >
                            <Specimen
                                name="Modal"
                                note="opened by anything carrying data-hs-overlay"
                            >
                                <Button data-hs-overlay="#demo-modal">Decline applicant</Button>

                                <Modal
                                    id="demo-modal"
                                    title="Decline this applicant?"
                                    description="The parent is emailed the reason you give."
                                    footer={
                                        <>
                                            <Button
                                                variant="secondary"
                                                data-hs-overlay="#demo-modal"
                                            >
                                                Cancel
                                            </Button>
                                            <Button
                                                variant="destructive"
                                                data-hs-overlay="#demo-modal"
                                            >
                                                Decline
                                            </Button>
                                        </>
                                    }
                                >
                                    <Field label="Reason" htmlFor="m-reason" required>
                                        <Textarea id="m-reason" placeholder="What was missing?" />
                                    </Field>
                                </Modal>
                            </Specimen>

                            <Specimen name="Drawer" note="slides in from the edge">
                                <Button variant="secondary" data-hs-overlay="#demo-drawer">
                                    Open student details
                                </Button>

                                <Drawer
                                    id="demo-drawer"
                                    title="Juan Dela Cruz"
                                    footer={
                                        <Button
                                            variant="secondary"
                                            data-hs-overlay="#demo-drawer"
                                        >
                                            Close
                                        </Button>
                                    }
                                >
                                    <dl className="space-y-3">
                                        <div>
                                            <dt className="text-muted-foreground text-xs">
                                                Student number
                                            </dt>
                                            <dd>SJ-2026-0001</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground text-xs">
                                                Grade level
                                            </dt>
                                            <dd>Grade 7, Rizal</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground text-xs">
                                                Balance
                                            </dt>
                                            <dd>₱0.00</dd>
                                        </div>
                                    </dl>
                                </Drawer>
                            </Specimen>

                            <Specimen name="Tooltip" note="hover or focus the button">
                                <Tooltip content="Voiding puts the amount back on the student's balance.">
                                    <Button variant="ghost">Void payment</Button>
                                </Tooltip>
                            </Specimen>

                            <Specimen
                                name="Tooltip, block"
                                note="on a read-only box; hover it or tab into it"
                            >
                                <Field label="Terms" htmlFor="demo-tooltip-block">
                                    <Tooltip block content="The active school year's terms can't be changed.">
                                        <Input
                                            id="demo-tooltip-block"
                                            value="2026-2027 (Active): Quarters"
                                            readOnly
                                        />
                                    </Tooltip>
                                </Field>
                            </Specimen>
                        </Section>

                        <Section
                            id="navigation"
                            title="Navigation"
                            description="How people move around a screen and between screens."
                        >
                            <Specimen name="Tabs">
                                <Tabs
                                    id="demo-tabs"
                                    tabs={[
                                        {
                                            id: 'details',
                                            label: 'Details',
                                            content: <p>The student's own information.</p>,
                                        },
                                        {
                                            id: 'fees',
                                            label: 'Fees',
                                            content: <p>Charges, discounts and payments.</p>,
                                        },
                                        {
                                            id: 'history',
                                            label: 'History',
                                            content: (
                                                <p>Every change, with who made it and when.</p>
                                            ),
                                        },
                                    ]}
                                />
                            </Specimen>

                            <Specimen
                                name="Tabs"
                                note="actions: buttons at the right end of the tab row that belong to one tab, shown only while it is open. Switch to Fees to see them"
                            >
                                <Tabs
                                    id="demo-tabs-actions"
                                    tabs={[
                                        {
                                            id: 'information',
                                            label: 'Information',
                                            content: <p>What the family told the school.</p>,
                                        },
                                        {
                                            id: 'fees',
                                            label: 'Fees',
                                            content: <p>Charges, discounts and payments.</p>,
                                            actions: (
                                                <>
                                                    <Button size="sm">Record Payment</Button>
                                                    <Button variant="secondary" size="sm">
                                                        Payment History
                                                    </Button>
                                                </>
                                            ),
                                        },
                                        {
                                            id: 'documents',
                                            label: 'Documents',
                                            content: <p>The files sent with the application.</p>,
                                        },
                                    ]}
                                />
                            </Specimen>

                            <Specimen
                                name="Tabs"
                                note="selected: opened on Fees rather than the first tab, as a page does when its address names the tab, so a save made on Fees comes back to Fees"
                            >
                                <Tabs
                                    id="demo-tabs-selected"
                                    selected="fees"
                                    tabs={[
                                        {
                                            id: 'information',
                                            label: 'Information',
                                            content: <p>What the family told the school.</p>,
                                        },
                                        {
                                            id: 'fees',
                                            label: 'Fees',
                                            content: <p>Charges, discounts and payments.</p>,
                                        },
                                        {
                                            id: 'documents',
                                            label: 'Documents',
                                            content: <p>The files sent with the application.</p>,
                                        },
                                    ]}
                                />
                            </Specimen>

                            <Specimen name="Breadcrumb">
                                <Breadcrumb
                                    crumbs={[
                                        { label: 'Students', href: '#' },
                                        { label: 'Grade 7, Rizal', href: '#' },
                                        { label: 'Juan Dela Cruz' },
                                    ]}
                                />
                            </Specimen>

                            <Specimen name="Dropdown">
                                <Dropdown
                                    trigger={<Button variant="secondary">Actions</Button>}
                                    items={[
                                        { label: 'Print statement of account' },
                                        { label: 'Move to another section' },
                                        { label: 'Cancel enrollment', destructive: true },
                                    ]}
                                />
                            </Specimen>

                            <Specimen
                                name="SideMenu"
                                note="a folder (Extra charges) opens and closes; it starts open on one of its pages"
                            >
                                <div className="max-w-xs">
                                    <SideMenu
                                        current="#bulk-charges"
                                        groups={[
                                            {
                                                label: 'Admission',
                                                items: [
                                                    {
                                                        label: 'Applicants',
                                                        href: '#applicants',
                                                        count: 12,
                                                    },
                                                    { label: 'Admission form', href: '#form' },
                                                ],
                                            },
                                            {
                                                label: 'Students',
                                                items: [
                                                    { label: 'Enrollment', href: '#enrollment' },
                                                    { label: 'Sections', href: '#sections' },
                                                ],
                                            },
                                            {
                                                label: 'Payments',
                                                items: [
                                                    { label: 'Collect payment', href: '#collect' },
                                                    {
                                                        label: 'Extra charges',
                                                        items: [
                                                            {
                                                                label: 'Single student charge',
                                                                href: '#single-charge',
                                                            },
                                                            { label: 'Bulk charges', href: '#bulk-charges' },
                                                        ],
                                                    },
                                                ],
                                            },
                                        ]}
                                    />
                                </div>
                            </Specimen>
                        </Section>

                        <Section
                            id="messages"
                            title="Messages"
                            description="How the system tells someone what happened, or what is about to."
                        >
                            <Specimen
                                name="Alert"
                                note="tone: success | warning | error | info. The last has an icon and onDismiss, as the tip on Collect payment"
                            >
                                <div className="space-y-3">
                                    <Alert tone="success" title="Payment recorded">
                                        OR 004512 for ₱5,000.00.
                                    </Alert>
                                    <Alert tone="warning" title="Owes ₱3,500 from 2025-2026">
                                        You can still enroll this student.
                                    </Alert>
                                    <Alert tone="error" title="That OR number is already used">
                                        One payment, one OR number.
                                    </Alert>
                                    <Alert tone="info" title="Admission closes on 30 April" />
                                    <Alert tone="success" title="Tip" icon={<span className="text-3xl leading-none" aria-hidden="true">💡</span>} onDismiss={() => {}}>
                                        Tick a term to pay all of it.
                                    </Alert>
                                </div>
                            </Specimen>

                            <Specimen name="Badge" note="also shown in the table above">
                                <Row>
                                    <Badge tone="success">Enrolled</Badge>
                                    <Badge tone="warning">Pending</Badge>
                                    <Badge tone="error">Overdue</Badge>
                                    <Badge tone="info">Upcoming</Badge>
                                    <Badge>Draft</Badge>
                                    <Badge tone="neutral">
                                        A status label holding far more text than a status label
                                        should ever hold
                                    </Badge>
                                </Row>
                            </Specimen>

                            <Specimen name="Badge" note="tone inverse: on a bar filled with the scheme's colour">
                                <div className="bg-primary text-primary-foreground inline-flex items-center gap-2 rounded-lg px-3 py-2 text-sm">
                                    2nd Payment <Badge tone="inverse">Partially paid</Badge>
                                </div>
                            </Specimen>

                            <Specimen
                                name="StatusDot"
                                note="a quieter status for a column of them, e.g. the Applicants list. Same colours as Badge; the name is always written out."
                            >
                                <Row>
                                    <StatusDot tone="info">Submitted</StatusDot>
                                    <StatusDot tone="success">Approved</StatusDot>
                                    <StatusDot tone="neutral">Declined</StatusDot>
                                    <StatusDot tone="warning">Pending</StatusDot>
                                    <StatusDot tone="error">Overdue</StatusDot>
                                </Row>
                            </Specimen>

                            <Specimen
                                name="ToastStack"
                                note="appears in the corner and fades on its own, and a longer message stays longer. Every message the server sends after an action (a save, a removal, being sent away from a page) arrives as one of these, shown by the school and admin frames"
                            >
                                <Row>
                                    <Button onClick={() => addToast('success', 'Payment recorded.')}>
                                        Show a success message
                                    </Button>
                                    <Button
                                        variant="secondary"
                                        onClick={() =>
                                            addToast(
                                                'warning',
                                                'You no longer have access to that page, so you were brought here.',
                                            )
                                        }
                                    >
                                        Show a warning message
                                    </Button>
                                    <Button
                                        variant="destructive"
                                        onClick={() =>
                                            addToast('error', 'Could not save. Try again.')
                                        }
                                    >
                                        Show an error message
                                    </Button>
                                </Row>
                            </Specimen>
                        </Section>

                        <Section
                            id="containers"
                            title="Containers"
                            description="The boxes everything else sits inside."
                        >
                            <Specimen name="Card" note="plain">
                                <Card>The simplest card: a box with a border and padding.</Card>
                            </Specimen>

                            <Specimen name="Card" note="with a heading, actions and a footer">
                                <Card
                                    title="Schedule of fees"
                                    description="Grade 7, 2026-2027"
                                    actions={
                                        <>
                                            <Button size="sm" variant="secondary">
                                                Edit
                                            </Button>
                                            <Dropdown
                                                align="end"
                                                trigger={
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        iconOnly
                                                        aria-label="More"
                                                    >
                                                        <DotsIcon />
                                                    </Button>
                                                }
                                                items={[
                                                    { label: 'Duplicate to another grade' },
                                                    { label: 'Delete', destructive: true },
                                                ]}
                                            />
                                        </>
                                    }
                                    footer="Last changed 16 Oct 2026 by Jun Alcantara."
                                >
                                    <dl className="divide-border divide-y">
                                        {[
                                            ['Tuition', '₱20,000'],
                                            ['Books', '₱3,000'],
                                        ].map(([item, amount]) => (
                                            <div key={item} className="flex justify-between py-2">
                                                <dt className="text-muted-foreground">{item}</dt>
                                                <dd className="tabular-nums">{amount}</dd>
                                            </div>
                                        ))}
                                        <div className="flex justify-between py-2 font-semibold">
                                            <dt>Total</dt>
                                            <dd className="tabular-nums">₱23,000</dd>
                                        </div>
                                    </dl>
                                </Card>
                            </Specimen>

                            <Specimen name="Divider">
                                <p>Guardian information</p>
                                <Divider label="Student information" />
                                <p>Student information</p>
                                <Divider />
                                <p>After a plain divider.</p>
                            </Specimen>

                            <AccordionSpecimen />
                        </Section>

                        <Section
                            id="layout"
                            title="Page layout"
                            description="The frame a whole screen is built inside, rather than a piece that sits on one."
                        >
                            <Specimen
                                name="Topbar"
                                note="on its own, without a menu for the button to drive"
                            >
                                <Topbar
                                    brand="SMS v2"
                                    right={
                                        <Dropdown
                                            align="end"
                                            trigger={
                                                <span className="text-foreground hover:bg-muted-hover rounded-lg px-2.5 py-1.5 text-sm">
                                                    Jun Alcantara
                                                </span>
                                            }
                                            items={[{ label: 'Sign out', destructive: true }]}
                                        />
                                    }
                                />
                            </Specimen>

                            <Specimen
                                name="AppShell"
                                note="with no menu groups: no column, and no button in the bar to open one. This is what the setup wizard uses"
                            >
                                <div className="ring-border h-72 overflow-hidden rounded-xl ring-1">
                                    <AppShell
                                        groups={[]}
                                        brand="SMS v2"
                                        account={
                                            <span className="text-foreground px-2.5 py-1.5 text-sm">
                                                Jun Alcantara
                                            </span>
                                        }
                                    >
                                        <Card title="Nowhere else to go">
                                            <p className="text-muted-foreground">
                                                A school still being set up has one screen, so it
                                                is given one screen, not a frame suggesting
                                                otherwise.
                                            </p>
                                        </Card>
                                    </AppShell>
                                </div>
                            </Specimen>

                            <Specimen
                                name="WarningStrip"
                                note="one thin line above the top bar, for something true of every page while it lasts, with at most one action. AppShell takes it as notice, as in the frame below"
                            >
                                <WarningStrip action={{ label: 'Back to admin', onClick: () => {} }}>
                                    You are signed in as <strong>Maricel Santos</strong>. Anything you
                                    save shows under their name.
                                </WarningStrip>
                            </Specimen>

                            <Specimen
                                name="AppShell"
                                note="use the button at the top left to narrow the menu to a rail. The choice is remembered. Here with a WarningStrip as its notice"
                            >
                                <div className="ring-border h-[28rem] overflow-hidden rounded-xl ring-1">
                                    <AppShell
                                        notice={
                                            <WarningStrip action={{ label: 'Back to admin', onClick: () => {} }}>
                                                You are signed in as <strong>Maricel Santos</strong>.
                                            </WarningStrip>
                                        }
                                        groups={DEMO_MENU}
                                        current={demoPage}
                                        onSelect={setDemoPage}
                                        account={
                                            <Dropdown
                                                align="end"
                                                trigger={
                                                    <span className="text-foreground hover:bg-muted-hover rounded-lg px-2.5 py-1.5 text-sm">
                                                        Jun Alcantara
                                                    </span>
                                                }
                                                items={[{ label: 'Sign out', destructive: true }]}
                                            />
                                        }
                                    >
                                        <Card title="The page goes here">
                                            <p className="text-muted-foreground">
                                                Everything a screen draws sits in this space. The
                                                bar and the menu stay still while this part
                                                scrolls.
                                            </p>
                                        </Card>
                                    </AppShell>
                                </div>
                            </Specimen>
                        </Section>

                        <Section
                            id="step-by-step"
                            title="Step by step"
                            description="For a job too long for one screen, and for lists whose order is the thing being decided."
                        >
                            <Specimen
                                name="WizardProgress"
                                note="finished steps link back; steps not yet reached are plain text, because a link the server would refuse is worse than none"
                            >
                                <WizardProgress steps={DEMO_WIZARD_STEPS} />
                            </Specimen>

                            <Specimen
                                name="WizardProgress"
                                note="first step, nothing finished yet"
                            >
                                <WizardProgress
                                    steps={DEMO_WIZARD_STEPS.map((step, index) => ({
                                        ...step,
                                        done: false,
                                        current: index === 0,
                                        url: index === 0 ? '#step-by-step' : null,
                                    }))}
                                />
                            </Specimen>

                            <Specimen
                                name="WizardStepList"
                                note="every step down one side, with its picture and what it asks for; for a wide screen beside the form. The current step is ringed, finished ones are ticked and link back, ones ahead are faded"
                            >
                                <div className="max-w-xs">
                                    <WizardStepList steps={DEMO_WIZARD_STEPS_DESCRIBED} title="School setup" />
                                </div>
                            </Specimen>

                            <Specimen
                                name="WizardProgress"
                                note="every step finished"
                            >
                                <WizardProgress
                                    steps={DEMO_WIZARD_STEPS.map((step, index) => ({
                                        ...step,
                                        done: true,
                                        current: index === DEMO_WIZARD_STEPS.length - 1,
                                        url: '#step-by-step',
                                    }))}
                                />
                            </Specimen>

                            <Specimen
                                name="ReorderableList"
                                note="tone: card, standing on a page of its own. Drag a row, or focus its grip and use the up and down arrow keys; both have to work"
                            >
                                <ReorderableList
                                    items={levels}
                                    itemKey={(level) => level}
                                    onReorder={setLevels}
                                    label="Grade levels"
                                >
                                    {(level, index) => (
                                        <div className="flex items-center justify-between gap-3 py-1">
                                            <span className="text-foreground text-sm">{level}</span>
                                            <span className="text-muted-foreground text-xs tabular-nums">
                                                {index + 1}
                                            </span>
                                        </div>
                                    )}
                                </ReorderableList>
                            </Specimen>

                            <Specimen
                                name="MasterDetail"
                                note="pick a set on the left and it fills the panel: one card split by a line, never a card inside a card"
                            >
                                <MasterDetail
                                    list={
                                        <MasterDetailPane title="Sets of terms">
                                            <ReorderableList
                                                items={DEMO_TERM_SETS}
                                                itemKey={(set) => set.name}
                                                onReorder={() => {}}
                                                label="Sets of terms"
                                                isSelected={(set) => set.name === termSet}
                                                tone="flat"
                                            >
                                                {(set) => (
                                                    <button
                                                        type="button"
                                                        onClick={() => setTermSet(set.name)}
                                                        className="grow rounded py-1 text-start"
                                                    >
                                                        <span className="text-foreground block text-sm">
                                                            {set.name}
                                                        </span>
                                                        <span className="text-muted-foreground block text-xs">
                                                            {set.terms.length} terms
                                                        </span>
                                                    </button>
                                                )}
                                            </ReorderableList>
                                        </MasterDetailPane>
                                    }
                                    detail={
                                        <MasterDetailPane title={termSet}>
                                            <p className="text-muted-foreground">
                                                {DEMO_TERM_SETS.find((set) => set.name === termSet)
                                                    ?.terms.join(', ')}
                                            </p>
                                        </MasterDetailPane>
                                    }
                                />
                            </Specimen>

                            <Specimen
                                name="MasterDetailEmpty"
                                note="what the panel shows before anything has been added"
                            >
                                <MasterDetail
                                    list={
                                        <MasterDetailPane title="Sets of terms">
                                            <p className="text-muted-foreground">
                                                Nothing here yet.
                                            </p>
                                        </MasterDetailPane>
                                    }
                                    detail={
                                        <MasterDetailEmpty>
                                            Add a set of terms to begin. Most schools need one,
                                            called something like Quarters or Semesters.
                                        </MasterDetailEmpty>
                                    }
                                />
                            </Specimen>

                            <Specimen
                                name="ReorderableList"
                                note="tone: flat, for rows inside a card, where a ring on each one would stack boxes inside boxes"
                            >
                                <Card title="Terms">
                                    <ReorderableList
                                        items={levels}
                                        itemKey={(level) => level}
                                        onReorder={setLevels}
                                        label="Grade levels"
                                        tone="flat"
                                    >
                                        {(level) => (
                                            <span className="text-foreground grow py-1 text-sm">
                                                {level}
                                            </span>
                                        )}
                                    </ReorderableList>
                                </Card>
                            </Specimen>

                            <Specimen name="ReorderableList" note="a single row has nowhere to go">
                                <ReorderableList
                                    items={['Kinder']}
                                    itemKey={(level) => level}
                                    onReorder={() => {}}
                                    label="Grade levels"
                                >
                                    {(level) => (
                                        <span className="text-foreground grow py-1 text-sm">
                                            {level}
                                        </span>
                                    )}
                                </ReorderableList>
                            </Specimen>
                        </Section>

                        <AccessSection />

                        <SetupWizardSection />

                        <GettingStartedSection />
                    </main>
                </div>
            </div>

            <ToastStack messages={toasts} onExpire={expireToast} />
        </>
    );
}

function HomeIcon() {
    return (
        <svg
            className="size-4"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M3 10.5 12 3l9 7.5M5.5 9.5V20h13V9.5" />
        </svg>
    );
}

function InboxIcon() {
    return (
        <svg
            className="size-4"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M3 13h5l1.5 3h5L16 13h5M3 13l3-8h12l3 8v6H3Z" />
        </svg>
    );
}

function PeopleIcon() {
    return (
        <svg
            className="size-4"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <circle cx="9" cy="8" r="3" />
            <path d="M3 19c0-3 2.7-5 6-5s6 2 6 5M16 11a3 3 0 1 0-1.5-5.6M17 19c0-2-.8-3.6-2-4.6" />
        </svg>
    );
}

function PencilIcon() {
    return (
        <svg
            className="size-4"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
        </svg>
    );
}

function DotsIcon() {
    return (
        <svg
            className="size-4"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="currentColor"
            aria-hidden="true"
        >
            <circle cx="12" cy="5" r="1.5" />
            <circle cx="12" cy="12" r="1.5" />
            <circle cx="12" cy="19" r="1.5" />
        </svg>
    );
}
