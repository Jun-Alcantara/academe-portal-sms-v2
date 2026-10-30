import { Badge, Button, formatPeso, type Column } from '@/components/ui';
import type { PaymentRow } from './types';

/**
 * The payments list's columns. A voided payment keeps its row, struck
 * through and marked, so the list still accounts for every invoice no.
 */
export function paymentColumns(onVoid: (payment: PaymentRow) => void): Column<PaymentRow>[] {
    return [
        { key: 'date', header: 'Date', cell: (row) => <span className="whitespace-nowrap">{row.paidOn}</span> },
        {
            key: 'or',
            header: 'Invoice no.',
            cell: (row) => (
                <span className="flex items-center gap-2 whitespace-nowrap">
                    {row.orNumber}
                    {row.voided && <Badge tone="error">Voided</Badge>}
                </span>
            ),
        },
        {
            key: 'student',
            header: 'Student',
            cell: (row) => (
                <span className="block">
                    <span className="text-foreground block">{row.student}</span>
                    <span className="text-muted-foreground block text-xs tabular-nums">{row.studentNumber}</span>
                </span>
            ),
        },
        {
            key: 'category',
            header: 'Paid by',
            cell: (row) => (
                <span className="block">
                    <span className="block">{row.category}</span>
                    {row.reference && <span className="text-muted-foreground block text-xs">{row.reference}</span>}
                </span>
            ),
        },
        {
            key: 'amount',
            header: 'Amount',
            numeric: true,
            cell: (row) => (
                <span className={row.voided ? 'text-muted-foreground line-through' : ''}>{formatPeso(row.amount)}</span>
            ),
        },
        { key: 'by', header: 'Recorded by', cell: (row) => row.recordedBy },
        {
            key: 'actions',
            header: <span className="sr-only">Actions</span>,
            align: 'end',
            cell: (row) =>
                row.voidUrl && (
                    <Button variant="ghost-destructive" size="sm" onClick={() => onVoid(row)}>
                        Void
                    </Button>
                ),
        },
    ];
}
