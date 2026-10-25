import { useState } from 'react';
import {
    ActivityList,
    Avatar,
    AvatarPicker,
    PermissionChecklist,
    type PermissionGroup,
} from '@/components/ui';
import { Row, Section, Specimen } from './Section';

/* A few of the real permission groups, so the specimen reads like the roles
   screen rather than like lorem ipsum. */
const DEMO_GROUPS: PermissionGroup[] = [
    {
        label: 'School setup',
        permissions: [
            { value: 'years', label: 'Manage school years and terms' },
            { value: 'sections', label: 'Manage grade levels and sections' },
        ],
    },
    {
        label: 'Fees',
        permissions: [
            { value: 'discounts', label: 'Give discounts' },
            { value: 'payments', label: 'Record payments' },
            { value: 'void', label: 'Void payments' },
            { value: 'reports', label: 'View fee reports' },
        ],
    },
    {
        label: 'Staff',
        permissions: [{ value: 'staff', label: 'Manage staff' }],
    },
];

const ALL = DEMO_GROUPS.flatMap((group) => group.permissions.map((p) => p.value));

const DEMO_HISTORY = [
    {
        id: 3,
        title: 'Changed roles',
        actor: 'Maria Santos',
        at: 'Oct 17, 2026 2:41 PM',
        body: 'From Cashier to Cashier, Registrar.',
    },
    { id: 2, title: 'Accepted the invite', actor: 'Ana Reyes', at: 'Oct 16, 2026 9:02 AM' },
    {
        id: 1,
        title: 'Invited',
        actor: 'Maria Santos',
        at: 'Oct 15, 2026 4:15 PM',
        body: 'Sent to ana.reyes@example.com, as Cashier.',
    },
];

/* A stand-in for an uploaded photograph. Drawn here rather than fetched, so
   the showcase needs no network and no real person's face appears on it. */
const DEMO_FACE =
    'data:image/svg+xml;utf8,' +
    encodeURIComponent(
        `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96">
            <defs><linearGradient id="g" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#7dd3fc"/><stop offset="1" stop-color="#4f46e5"/>
            </linearGradient></defs>
            <rect width="96" height="96" fill="url(#g)"/>
            <circle cx="48" cy="38" r="17" fill="#ffffff" opacity="0.92"/>
            <path d="M14 96c0-20 15-32 34-32s34 12 34 32z" fill="#ffffff" opacity="0.92"/>
        </svg>`.replace(/\s+/g, ' '),
    );

/* Names long and short, in one word and in four, so the initials are shown
   doing the only interesting thing they do: picking two letters out of a
   name nobody wrote with initials in mind. */
const DEMO_PEOPLE = ['Juan Dela Cruz', 'Ana Reyes', 'Maria Clara Santos Vicente', 'Madonna'];

/** The pieces the roles and staff screens are built from. */
export function AccessSection() {
    const [ticked, setTicked] = useState(['discounts', 'payments', 'reports']);
    const [picked, setPicked] = useState<File | null>(null);

    return (
        <Section
            id="access"
            title="People and access"
            description="Who can do what, and the record of who changed it."
        >
            <Specimen name="Avatar" note="no picture uploaded, so it shows their initials on a colour of their own">
                <Row>
                    {DEMO_PEOPLE.map((name) => (
                        <Avatar key={name} name={name} />
                    ))}
                </Row>
            </Specimen>

            <Specimen name="Avatar" note="every size: xs, sm, md, lg, xl">
                <Row>
                    <Avatar name="Ana Reyes" size="xs" />
                    <Avatar name="Ana Reyes" size="sm" />
                    <Avatar name="Ana Reyes" size="md" />
                    <Avatar name="Ana Reyes" size="lg" />
                    <Avatar name="Ana Reyes" size="xl" />
                </Row>
            </Specimen>

            <Specimen
                name="Avatar"
                note="placeholder: a drawn figure instead of initials, one for each gender, each in its own colour. A student's page uses these until a photo is added. Every size, then the two side by side."
            >
                <Row>
                    <Avatar name="Juan Santos" placeholder="male" size="xs" />
                    <Avatar name="Juan Santos" placeholder="male" size="sm" />
                    <Avatar name="Juan Santos" placeholder="male" size="md" />
                    <Avatar name="Juan Santos" placeholder="male" size="lg" />
                    <Avatar name="Juan Santos" placeholder="male" size="xl" />
                    <Avatar name="Ana Reyes" placeholder="female" size="xl" />
                    <Avatar name="Ana Reyes" placeholder="female" size="lg" />
                    <Avatar name="Ana Reyes" placeholder="female" size="md" />
                    <Avatar name="Ana Reyes" placeholder="female" size="sm" />
                    <Avatar name="Ana Reyes" placeholder="female" size="xs" />
                </Row>
            </Specimen>

            <Specimen name="Avatar" note="with a picture, and with one whose file has gone missing">
                <Row>
                    <Avatar name="Ana Reyes" src={DEMO_FACE} size="lg" />
                    <Avatar name="Juan Dela Cruz" src="/nothing-is-here.png" size="lg" />
                </Row>
            </Specimen>

            <Specimen
                name="AvatarPicker"
                note="hover or focus the circle to change it, or drop a file on it"
            >
                <Row>
                    <AvatarPicker
                        name="Ana Reyes"
                        currentUrl={null}
                        file={picked}
                        onChange={setPicked}
                    />
                    <AvatarPicker
                        name="Juan Dela Cruz"
                        currentUrl={DEMO_FACE}
                        file={null}
                        onChange={() => {}}
                    />
                </Row>
            </Specimen>

            <Specimen name="AvatarPicker" note="read-only, beyond this person's reach to change">
                <AvatarPicker
                    name="Maria Clara Santos Vicente"
                    currentUrl={null}
                    file={null}
                    onChange={() => {}}
                    readOnly
                />
            </Specimen>

            <Specimen name="PermissionChecklist" note="tick boxes, or a whole group at once">
                <PermissionChecklist
                    id="demo-perms"
                    groups={DEMO_GROUPS}
                    selected={ticked}
                    onChange={setTicked}
                />
            </Specimen>

            <Specimen name="PermissionChecklist" note="everything ticked">
                <PermissionChecklist
                    id="demo-perms-all"
                    groups={DEMO_GROUPS}
                    selected={ALL}
                    onChange={() => {}}
                />
            </Specimen>

            <Specimen name="PermissionChecklist" note="disabled: shown, but cannot be changed">
                <PermissionChecklist
                    id="demo-perms-locked"
                    groups={DEMO_GROUPS}
                    selected={['sections']}
                    onChange={() => {}}
                    disabled
                />
            </Specimen>

            <Specimen name="ActivityList" note="a history, newest first">
                <ActivityList items={DEMO_HISTORY} />
            </Specimen>

            <Specimen name="ActivityList" note="nothing yet">
                <ActivityList items={[]} empty="No changes have been recorded." />
            </Specimen>
        </Section>
    );
}
