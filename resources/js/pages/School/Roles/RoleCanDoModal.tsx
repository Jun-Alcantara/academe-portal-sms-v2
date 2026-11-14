import { router } from '@inertiajs/react';
import { Button, Modal } from '@/components/ui';

export interface CanDoGroup {
    group: string;
    things: string[];
}

export interface RoleCanDo {
    name: string;
    canDo: CanDoGroup[];
    editUrl: string;
}

/**
 * What one role allows, in plain words, opened from its "What this role can do?" button.
 * A count says how much; this says what, without opening the role to edit
 * it. One box for the whole list, filled with whichever role was clicked.
 */
export function RoleCanDoModal({ id, role }: { id: string; role: RoleCanDo | null }) {
    return (
        <Modal
            id={id}
            title={role === null ? 'What this role can do' : `What a ${role.name} can do`}
            footer={
                <>
                    <Button variant="secondary" data-hs-overlay={`#${id}`}>
                        Close
                    </Button>
                    {role !== null && <Button onClick={() => router.visit(role.editUrl)}>Edit this role</Button>}
                </>
            }
        >
            <div className="space-y-4">
                {role?.canDo.length === 0 && (
                    <p className="text-muted-foreground text-sm">
                        Nothing yet. Edit this role to choose what it can do.
                    </p>
                )}
                {role?.canDo.map((group) => (
                    <section key={group.group}>
                        <h4 className="text-muted-foreground text-xs font-medium uppercase">{group.group}</h4>
                        <ul className="mt-1.5 space-y-1">
                            {group.things.map((thing) => (
                                <li key={thing} className="text-foreground flex items-start gap-2 text-sm">
                                    <TickIcon />
                                    {thing}
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}
            </div>
        </Modal>
    );
}

function TickIcon() {
    return (
        <svg
            className="text-primary mt-0.5 size-4 shrink-0"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2.5"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M20 6 9 17l-5-5" />
        </svg>
    );
}
