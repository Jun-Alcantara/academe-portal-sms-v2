// Preline ships its own JavaScript and hangs these helpers off `window`.
// Declaring them here keeps TypeScript happy wherever we re-initialise Preline.
declare global {
    interface Window {
        HSStaticMethods: {
            autoInit: (collection?: string | string[]) => void;
        };
    }
}

export {};
