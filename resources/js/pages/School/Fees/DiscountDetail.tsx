import { router } from '@inertiajs/react';
import { Button, Field, Input, MasterDetailPane, PermissionChecklist } from '@/components/ui';
import { DiscountAmountField } from './DiscountAmountField';
import type { DiscountRow, FeeItemGroup } from './discountTypes';
import { RemoveDiscount } from './RemoveDiscount';

/**
 * The right-hand half of the discounts screen: one discount's name, how
 * much it takes off, and which fee items it comes off.
 */
export function DiscountDetail({
    row,
    errors,
    feeItemGroups,
    feeItemsUrl,
    autoFocusName,
    onChange,
    onRemove,
}: {
    row: DiscountRow;
    errors: Record<string, string>;
    feeItemGroups: FeeItemGroup[];
    feeItemsUrl: string;
    autoFocusName: boolean;
    onChange: (row: DiscountRow) => void;
    onRemove: () => void;
}) {
    return (
        <MasterDetailPane
            title={row.name.trim() === '' ? 'New discount' : row.name}
            actions={<RemoveDiscount row={row} onConfirm={onRemove} />}
        >
            <div className="space-y-6">
                <Field
                    label="Name"
                    htmlFor={`discount-name-${row.key}`}
                    required
                    error={errors.name}
                    help="What staff will pick from the list, such as Sibling discount or Academic scholar."
                >
                    <Input
                        id={`discount-name-${row.key}`}
                        value={row.name}
                        autoFocus={autoFocusName}
                        hasError={Boolean(errors.name)}
                        onChange={(event) => onChange({ ...row, name: event.target.value })}
                    />
                </Field>

                <DiscountAmountField row={row} error={errors.amount} onChange={onChange} />

                <div>
                    <p className="text-foreground text-sm font-medium">
                        Comes off
                        <span className="text-destructive ms-0.5" aria-hidden="true">
                            *
                        </span>
                    </p>
                    <p
                        className={`mt-1.5 mb-2 text-xs ${errors.fee_item_ids ? 'text-destructive' : 'text-muted-foreground'}`}
                    >
                        {errors.fee_item_ids ??
                            'Only the fee items ticked here are discounted. Everything else is charged in full.'}
                    </p>

                    {feeItemGroups.length === 0 ? (
                        <p className="text-muted-foreground text-sm">
                            You have no fee items yet.{' '}
                            <Button
                                variant="ghost-primary"
                                size="sm"
                                onClick={() => router.visit(feeItemsUrl)}
                            >
                                Add fee items
                            </Button>
                        </p>
                    ) : (
                        <PermissionChecklist
                            id={`discount-items-${row.key}`}
                            groups={feeItemGroups}
                            selected={row.feeItemIds}
                            onChange={(feeItemIds) => onChange({ ...row, feeItemIds })}
                        />
                    )}
                </div>
            </div>
        </MasterDetailPane>
    );
}
