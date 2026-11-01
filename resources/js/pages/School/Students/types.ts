import {
    basisPointsToPercent,
    formatPeso,
    type ActivityItem,
    type StatusTone,
} from '@/components/ui';
import type { ExtraChargeRow } from '../Payments/Charges/types';

/** One fee item a student is charged for. Amounts in centavos. */
export interface ChargeLine {
    id: number;
    label: string;
    price: number;
    /** What each discount the student holds took off it. */
    discounts: { name: string; amount: number }[];
    /** What is left to pay: the sum of its installments. */
    owed: number;
    dueAtEnrollment: boolean;
}

/** One payment a family makes, every charge's share of it added together. */
export interface PaymentLine {
    key: number;
    name: string;
    /** Readable already, e.g. "Aug 1, 2026". */
    dueOn: string;
    amount: number;
    /** What has been paid on it so far. */
    paid: number;
    /** Past its date with something still to pay. */
    overdue: boolean;
}

/** A discount given for the year, still held or since removed. */
export interface GivenDiscount {
    id: number;
    name: string;
    givenBy: string;
    givenOn: string;
    removedBy: string | null;
    removedOn: string | null;
    /** Null when it cannot be removed here: already removed, or not yours to remove. */
    removeUrl: string | null;
}

/** One of the school's discount types, as it can be picked. */
export interface DiscountChoice {
    id: number;
    name: string;
    kind: 'percentage' | 'fixed';
    /** Basis points for a percentage, centavos for a fixed sum. */
    amount: number;
}

/** One school year of the student: the yearly record. */
export interface YearRecord {
    id: number;
    schoolYear: string;
    gradeLevel: string;
    section: string | null;
    adviser: string | null;
    plan: string | null;
    status: string;
    statusTone: StatusTone;
    isEnrolled: boolean;
    /** Unpaid, Partially paid or Fully paid. Null until enrolled. */
    paymentStatus: string | null;
    enrollUrl: string | null;
    cancelUrl: string | null;
    /** The plan's fee items; extra charges are listed on their own. */
    charges: ChargeLine[];
    /** The year's extra charges, removed ones included, newest first. */
    extraCharges: ExtraChargeRow[];
    /** Where they are added and removed; null for staff who may not add charges. */
    chargesUrl: string | null;
    payments: PaymentLine[];
    discounts: GivenDiscount[];
    /** What may still be given: empty when nothing can be, for whatever reason. */
    discountChoices: DiscountChoice[];
    giveDiscountUrl: string;
    history: ActivityItem[];
}

/** "Scholar (50% off)" or "Employee (₱5,000.00 off)". */
export function discountLabel(choice: DiscountChoice): string {
    const off =
        choice.kind === 'percentage'
            ? `${basisPointsToPercent(choice.amount)}%`
            : formatPeso(choice.amount);

    return `${choice.name} (${off} off)`;
}
