import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Avatar, Badge, Button, SearchInput, Table, type Column } from '@/components/ui';
import { SchoolShell } from '../SchoolShell';
import { StaffStatusBadge } from './StaffStatusBadge';
import type { StaffRow } from './types';

interface IndexProps {
    staff: StaffRow[];
    /** What the list is narrowed to, as the server understood it. */
    search: string;
    listUrl: string;
    inviteUrl: string;
    logoutUrl: string;
}

/**
 * Everyone who works at the school, their roles, and whether they can sign
 * in. Nobody is ever removed from this list. A deactivated account stays,
 * because its name is on everything it did.
 */
export default function Index({ staff, search, listUrl, inviteUrl, logoutUrl }: IndexProps) {
    const [typed, setTyped] = useState(search);

    /*
     * Asked of the server once typing pauses, not on every key, and only the
     * list is reloaded, so the box keeps its focus and the page holds still.
     */
    useEffect(() => {
        if (typed.trim() === search) {
            return;
        }

        const timer = setTimeout(
            () =>
                router.get(listUrl, typed.trim() ? { search: typed.trim() } : {}, {
                    only: ['staff', 'search'],
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                }),
            300,
        );

        return () => clearTimeout(timer);
    }, [typed, search, listUrl]);

    const columns: Column<StaffRow>[] = [
        {
            key: 'name',
            header: 'Name',
            cell: (person) => (
                <div className="flex min-w-0 items-center gap-3">
                    <Avatar name={person.name} src={person.avatarUrl} size="sm" />
                    <div className="min-w-0">
                        <p className="text-foreground truncate font-medium">{person.name}</p>
                        <p className="text-muted-foreground truncate text-xs">{person.email}</p>
                    </div>
                </div>
            ),
        },
        {
            key: 'roles',
            header: 'Roles',
            cell: (person) => (
                <div className="flex flex-wrap gap-1">
                    {person.roleNames.map((role) => (
                        <Badge key={role}>{role}</Badge>
                    ))}
                </div>
            ),
        },
        {
            key: 'status',
            header: 'Status',
            cell: (person) => <StaffStatusBadge staff={person} />,
        },
        {
            key: 'actions',
            header: <span className="sr-only">Actions</span>,
            numeric: true,
            cell: (person) => (
                <Button variant="secondary" size="sm" onClick={() => router.visit(person.url)}>
                    Manage
                </Button>
            ),
        },
    ];

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Staff" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-foreground text-xl font-semibold">Staff</h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        Everyone who works at your school, and what they can do.
                    </p>
                </div>

                <Button onClick={() => router.visit(inviteUrl)}>Invite staff</Button>
            </div>

            <div className="mt-6">
                <Table
                    toolbar={
                        <SearchInput
                            aria-label="Search staff"
                            placeholder="Search by name or email"
                            value={typed}
                            onChange={(event) => setTyped(event.target.value)}
                        />
                    }
                    columns={columns}
                    rows={staff}
                    rowKey={(person) => String(person.id)}
                    empty={search ? 'Nobody matches that.' : 'Nobody has been invited yet.'}
                />
            </div>
        </SchoolShell>
    );
}
