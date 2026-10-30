export type PaymentMode = 'academe_portal' | 'instructions';

/** One payment method as the server sends it. */
export interface PaymentMethodProp {
    id: number;
    name: string;
    category: string | null;
    accountNumber: string;
    accountName: string;
    qrUrl: string | null;
}

/** One payment method on the screen, with any picture picked but not yet saved. */
export interface PaymentMethodRow {
    key: string;
    id: number | null;
    name: string;
    category: string;
    accountNumber: string;
    accountName: string;
    qrUrl: string | null;
    qr: File | null;
    removeQr: boolean;
}

export interface PaymentSettingsDraft {
    mode: PaymentMode;
    instructions: string;
    recipients: string;
    methods: PaymentMethodRow[];
}

export function asMethodRow(method: PaymentMethodProp): PaymentMethodRow {
    return {
        ...method,
        key: `saved-${method.id}`,
        category: method.category ?? '',
        qr: null,
        removeQr: false,
    };
}

/**
 * What Save sends. Sent as form data, because a QR picture is a file.
 * Choosing the Academe Portal page sends the mode alone: the server keeps
 * the school's own instructions as they were last saved.
 */
export function asPayload(draft: PaymentSettingsDraft) {
    if (draft.mode === 'academe_portal') {
        return { mode: draft.mode };
    }

    return {
        mode: draft.mode,
        instructions: draft.instructions,
        recipients: draft.recipients,
        methods: draft.methods.map((method) => ({
            id: method.id ?? '',
            name: method.name,
            category: method.category,
            account_number: method.accountNumber,
            account_name: method.accountName,
            ...(method.qr ? { qr: method.qr } : {}),
            remove_qr: method.removeQr ? 1 : 0,
        })),
    };
}
