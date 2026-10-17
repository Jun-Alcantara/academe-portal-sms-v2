import { useState } from 'react';
import { ActivityList, PermissionChecklist, type PermissionGroup } from '@/components/ui';
import { Section, Specimen } from './Section';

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

/** The pieces the roles and staff screens are built from. */
export function AccessSection() {
    const [ticked, setTicked] = useState(['discounts', 'payments', 'reports']);

    return (
        <Section
            id="access"
            title="People and access"
            description="Who can do what, and the record of who changed it."
        >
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

            <Specimen name="PermissionChecklist" note="disabled — shown, but cannot be changed">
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
