import { Head, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Alert, Badge, Button, Card } from '@/components/ui';
import { NameRows } from '../NameRows';
import type { Row } from '../rows';
import { SchoolShell } from '../SchoolShell';

interface CategoryRow extends Row {
    /** A payment or a payment method has it, so removing it hides it instead. */
    used: boolean;
}

interface PaymentCategoriesProps {
    categories: CategoryRow[];
    saveUrl: string;
    logoutUrl: string;
}

/**
 * How money reaches the school: Cash, a bank transfer, a check, an
 * e-wallet. Every payment method on Payment settings belongs to one, and
 * the cashier's payments are totalled by them.
 *
 * Cash is built in, so it sits above the list and cannot be renamed or
 * removed. Everything else is saved whole, in the order shown.
 */
export default function PaymentCategories({ categories, saveUrl, logoutUrl }: PaymentCategoriesProps) {
    const [rows, setRows] = useState<CategoryRow[]>(categories);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    useEffect(() => setRows(categories), [categories]);

    // Counted against what was saved, because a row added and removed again never held anything.
    const hiding = categories.filter(
        (saved) => saved.used && !rows.some((row) => row.id === saved.id),
    );

    const save = () => {
        setProcessing(true);
        router.post(
            saveUrl,
            { categories: rows.map((row) => ({ id: row.id, name: row.name })) },
            {
                preserveScroll: true,
                onError: setErrors,
                onSuccess: () => setErrors({}),
                onFinish: () => setProcessing(false),
            },
        );
    };

    return (
        <SchoolShell logoutUrl={logoutUrl}>
            <Head title="Payment categories" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-foreground text-xl font-semibold">Payment categories</h1>
                    <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                        How money reaches your school. Every payment method on Payment settings
                        belongs to one, and payments are totalled by them.
                    </p>
                </div>

                <Button onClick={save} disabled={processing}>
                    {processing ? 'Saving…' : 'Save categories'}
                </Button>
            </div>

            <div className="mt-6 max-w-2xl space-y-4">
                {hiding.length > 0 && (
                    <Alert tone="warning" title="Used categories are hidden, not deleted">
                        {hiding.map((row) => row.name).join(', ')}{' '}
                        {hiding.length === 1 ? 'is' : 'are'} already on a payment or a payment
                        method. {hiding.length === 1 ? 'It stops' : 'They stop'} being offered, and
                        what used {hiding.length === 1 ? 'it' : 'them'} keeps the name.
                    </Alert>
                )}

                <Card>
                    {/* Indented to sit with the names below, past the drag handles. */}
                    <div className="flex items-center justify-between gap-3 py-2 ps-12 pe-2">
                        <span className="text-foreground text-sm font-medium">Cash</span>
                        <Badge>Built in</Badge>
                    </div>

                    <NameRows
                        rows={rows}
                        onChange={(next) => setRows(next.map(asCategory))}
                        label="Payment categories"
                        placeholder="Category name"
                        addLabel="Add a category"
                        error={errors.categories}
                        errorFor={(index) => errors[`categories.${index}.name`]}
                    />

                    <p className="text-muted-foreground mt-4 text-xs">
                        Every category but Cash asks the cashier for a reference number, such as
                        the GCash reference, the bank reference or the check number.
                    </p>
                </Card>
            </div>
        </SchoolShell>
    );
}

/** A row back from NameRows. One just added has never been used. */
function asCategory(row: Row): CategoryRow {
    return { ...row, used: (row as Partial<CategoryRow>).used ?? false };
}
