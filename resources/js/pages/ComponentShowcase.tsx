import { Head } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import { Row, Section, Specimen } from '@/components/showcase/Section';
import { ThemeControls } from '@/components/showcase/ThemeControls';
import {
    Alert,
    Badge,
    Breadcrumb,
    Button,
    ButtonGroup,
    Card,
    Checkbox,
    DateInput,
    Divider,
    Drawer,
    Dropdown,
    Field,
    FileInput,
    FilterBar,
    Input,
    Modal,
    Pagination,
    Radio,
    Select,
    SideMenu,
    Switch,
    Table,
    Tabs,
    Textarea,
    ToastStack,
    Tooltip,
    usePrelineInit,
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
    const [toasts, setToasts] = useState<ToastMessage[]>([]);

    const expireToast = useCallback(
        (id: number) => setToasts((current) => current.filter((toast) => toast.id !== id)),
        [],
    );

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
                                note="variant: primary | secondary | destructive | ghost"
                            >
                                <Row>
                                    <Button>Save changes</Button>
                                    <Button variant="secondary">Cancel</Button>
                                    <Button variant="destructive">Delete applicant</Button>
                                    <Button variant="ghost">Skip</Button>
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
                        </Section>

                        <Section
                            id="tables"
                            title="Tables and lists"
                            description="How rows of records are shown, narrowed down and paged through."
                        >
                            <Specimen name="FilterBar + Table + Pagination">
                                <FilterBar>
                                    <Field label="Search" htmlFor="t-search">
                                        <Input id="t-search" placeholder="Name or student number" />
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
                                    <Button variant="secondary">Clear</Button>
                                </FilterBar>

                                <Table
                                    columns={COLUMNS}
                                    rows={SAMPLE_ROWS}
                                    rowKey={(row) => row.id}
                                    empty="No students match these filters."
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
                                    footer={
                                        <p className="text-muted-foreground text-xs">
                                            Last changed 16 Oct 2026.
                                        </p>
                                    }
                                >
                                    Tuition ₱20,000 · Books ₱3,000 · Total ₱23,000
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
                    </main>
                </div>
            </div>

            <ToastStack messages={toasts} onExpire={expireToast} />
        </>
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
