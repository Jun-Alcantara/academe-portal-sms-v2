import { Head } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { AccessSection } from '@/components/showcase/AccessSection';
import { Row, Section, Specimen } from '@/components/showcase/Section';
import { ThemeControls } from '@/components/showcase/ThemeControls';
import {
    Alert,
    AppShell,
    Badge,
    Breadcrumb,
    Button,
    ButtonGroup,
    Card,
    Checkbox,
    DateInput,
    DatePicker,
    MoneyInput,
    formatPeso,
    DateRangePicker,
    Divider,
    Drawer,
    Dropdown,
    Field,
    FileInput,
    FilterBar,
    ImagePicker,
    Input,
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
    Switch,
    Table,
    Tabs,
    Textarea,
    ToastStack,
    Topbar,
    Tooltip,
    usePrelineInit,
    WizardProgress,
    type Column,
    type ToastMessage,
} from '@/components/ui';

const GROUPS = [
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
 * Placeholder names — the local equivalent of "John Doe". No real student,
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
        level: 'Grade 12 — Science, Technology, Engineering and Mathematics',
        status: 'Overdue',
        balance: '12,750.00',
    },
];

/* Long enough that scanning it is worse than typing — which is the point. */
const SECTIONS = [
    { value: 'g7-rizal', label: 'Grade 7 — Rizal', hint: 'Adviser: Mrs. Reyes · 38 of 40' },
    { value: 'g7-bonifacio', label: 'Grade 7 — Bonifacio', hint: 'Adviser: Mr. Cruz · 40 of 40' },
    { value: 'g7-mabini', label: 'Grade 7 — Mabini', hint: 'Adviser: Ms. Lim · 31 of 40' },
    { value: 'g8-luna', label: 'Grade 8 — Luna', hint: 'Adviser: Mr. Tan · 36 of 40' },
    { value: 'g8-aguinaldo', label: 'Grade 8 — Aguinaldo', hint: 'Adviser: Mrs. Garcia · 39 of 40' },
    { value: 'g9-silang', label: 'Grade 9 — Silang', hint: 'Adviser: Ms. Ramos · 29 of 40' },
    { value: 'g9-jacinto', label: 'Grade 9 — Jacinto', hint: 'Adviser: Mr. Dizon · 33 of 40' },
    { value: 'g10-malvar', label: 'Grade 10 — Malvar', hint: 'Adviser: Mrs. Santos · 37 of 40' },
    { value: 'g10-dagohoy', label: 'Grade 10 — Dagohoy', hint: 'Adviser: Mr. Flores · 35 of 40' },
    { value: 'g11-stem-a', label: 'Grade 11 — STEM A', hint: 'Adviser: Ms. Navarro · 28 of 35' },
    { value: 'g11-abm-a', label: 'Grade 11 — ABM A', hint: 'Adviser: Mr. Ocampo · 30 of 35' },
    { value: 'g12-stem-a', label: 'Grade 12 — STEM A', hint: 'Adviser: Mrs. Villanueva · 32 of 35' },
];

const COLUMNS: Column<SampleRow>[] = [
    { key: 'name', header: 'Name', cell: (row) => row.name },
    { key: 'level', header: 'Grade level', cell: (row) => row.level },
    {
        key: 'status',
        header: 'Status',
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
    const [levels, setLevels] = useState(DEMO_LEVELS);
    const [termSet, setTermSet] = useState(DEMO_TERM_SETS[0].name);
    const [day, setDay] = useState('');
    // Whole centavos, the way every amount in SMS v2 is kept.
    const [price, setPrice] = useState(55050);
    const [span, setSpan] = useState({ start: '', end: '' });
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
                                SMS v2 — Component showcase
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

                        <Section
                            id="buttons"
                            title="Buttons"
                            description="The things people click to make something happen."
                        >
                            <Specimen
                                name="Button"
                                note="variant: primary | secondary | destructive | ghost | ghost-primary | ghost-destructive"
                            >
                                <Row>
                                    <Button>Save changes</Button>
                                    <Button variant="secondary">Cancel</Button>
                                    <Button variant="destructive">Delete applicant</Button>
                                    <Button variant="ghost">Skip</Button>
                                </Row>
                            </Specimen>

                            <Specimen
                                name="Button"
                                note="the quiet pair, for actions that repeat down a list — a filled button on every row shouts over the rows themselves"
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
                                note="states — normal, waiting for something to finish, unavailable"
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

                            <Specimen name="Button" note="iconOnly — always give it an aria-label">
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
                                name="Button"
                                note="holding far more text than it should — the label wraps, the layout holds"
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
                                        <Input id="f-lrn" placeholder="000000000000" />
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
                                                { value: 'cash', label: 'Cash — ₱22,000' },
                                                { value: 'quarterly', label: 'Quarterly — ₱23,000' },
                                                { value: 'monthly', label: 'Monthly — ₱24,000' },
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
                                                { value: 'rizal', label: 'Grade 7 — Rizal' },
                                                { value: 'bonifacio', label: 'Grade 7 — Bonifacio' },
                                            ]}
                                        />
                                    </Field>
                                </div>
                            </Specimen>

                            <Specimen
                                name="Field + SearchableSelect"
                                note="for lists too long to scan — type to narrow it down"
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
                                name="MoneyInput"
                                note="shows and takes pesos, gives back whole centavos — every amount in SMS v2 is stored as centavos, because pesos written as decimals drift by a fraction of a centavo when added or split"
                            >
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        label="Price"
                                        htmlFor="showcase-price"
                                        help={`${price} centavos — ${formatPeso(price)}`}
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
                                name="DateRangePicker"
                                note="for the things that genuinely are a span — a school year, a term. Two separate fields let someone save an end before its start; a span cannot be drawn backwards"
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
                                note="click the picture for a full-size look, or drop a new one on it — a path in a box says nothing about whether a logo is right"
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
                                name="FilterBar + Table + Pagination"
                                note="type in Search — only the rows reload, everything around them holds still"
                            >
                                <FilterBar>
                                    <Field label="Search" htmlFor="t-search">
                                        <Input
                                            id="t-search"
                                            value={search}
                                            onChange={(event) => setSearch(event.target.value)}
                                            placeholder="Try: grade 9, maria, overdue"
                                        />
                                    </Field>
                                    <Field label="Status" htmlFor="t-status">
                                        <Select
                                            id="t-status"
                                            defaultValue=""
                                            placeholder="Any status"
                                            options={[
                                                { value: 'enrolled', label: 'Enrolled' },
                                                { value: 'pending', label: 'Pending' },
                                                { value: 'overdue', label: 'Overdue' },
                                            ]}
                                        />
                                    </Field>
                                    <Button variant="secondary" onClick={() => setSearch('')}>
                                        Clear
                                    </Button>
                                </FilterBar>

                                <Table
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
                                            <dd>Grade 7 — Rizal</dd>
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

                            <Specimen name="Breadcrumb">
                                <Breadcrumb
                                    crumbs={[
                                        { label: 'Students', href: '#' },
                                        { label: 'Grade 7 — Rizal', href: '#' },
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

                            <Specimen name="SideMenu">
                                <div className="max-w-xs">
                                    <SideMenu
                                        current="#enrollment"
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
                            <Specimen name="Alert" note="tone: success | warning | error | info">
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

                            <Specimen
                                name="ToastStack"
                                note="appears in the corner and fades on its own"
                            >
                                <Row>
                                    <Button onClick={() => addToast('success', 'Payment recorded.')}>
                                        Show a success message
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
                                    description="Grade 7 — 2026-2027"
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
                                note="with no menu groups: no column, and no button in the bar to open one — what the setup wizard uses"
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
                                                is given one screen — not a frame suggesting
                                                otherwise.
                                            </p>
                                        </Card>
                                    </AppShell>
                                </div>
                            </Specimen>

                            <Specimen
                                name="AppShell"
                                note="use the button at the top left to narrow the menu to a rail — the choice is remembered"
                            >
                                <div className="ring-border h-[28rem] overflow-hidden rounded-xl ring-1">
                                    <AppShell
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
                                note="tone: card — standing on a page of its own. Drag a row, or focus its grip and use the up and down arrow keys; both have to work"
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
                                note="pick a set on the left and it fills the panel — one card split by a line, never a card inside a card"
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
                                            Add a set of terms to begin — most schools need one,
                                            called something like Quarters or Semesters.
                                        </MasterDetailEmpty>
                                    }
                                />
                            </Specimen>

                            <Specimen
                                name="ReorderableList"
                                note="tone: flat — for rows inside a card, where a ring on each one would stack boxes inside boxes"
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
