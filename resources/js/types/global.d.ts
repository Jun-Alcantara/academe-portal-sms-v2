// Preline ships its own JavaScript and hangs these helpers off `window`.
// Declaring them here keeps TypeScript happy wherever we re-initialise Preline.
declare global {
    interface Window {
        HSStaticMethods: {
            autoInit: (collection?: string | string[]) => void;
        };
        /**
         * Every overlay Preline has wired up. There is no `HSOverlay`
         * helper on window in Preline 4, so this collection is the only way
         * to reach an open or close from code, which is needed for the one
         * case a trigger button cannot cover: closing a box only once the
         * server has accepted what was in it.
         */
        $hsOverlayCollection?: {
            id: string;
            element: { el: HTMLElement; close: () => void; open: () => void };
        }[];
        /** Every tooltip Preline has wired up, for opening one on focus. See Tooltip. */
        $hsTooltipCollection?: {
            element: { el: HTMLElement; show: () => void; hide: () => void };
        }[];
    }
}

export {};
