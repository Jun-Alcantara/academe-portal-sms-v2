/**
 * Opening a Preline overlay from code, for a box that only sometimes needs
 * to appear before an action, so no button can carry the trigger.
 */
export function openOverlay(id: string): void {
    window.$hsOverlayCollection
        ?.find((entry) => entry.element?.el?.id === id)
        ?.element.open();
}

/**
 * Closing a Preline overlay from code.
 *
 * Nearly every modal closes from a button carrying `data-hs-overlay`, and
 * that is the way to do it. This is for the one case a button cannot
 * cover: a box that should stay open when the server refuses what was in
 * it, and close only when it does not.
 *
 * Reached through Preline's own collection rather than a global helper.
 * Preline 4 ships no `window.HSOverlay`, so a call to it fails silently
 * and the box simply never closes.
 */
export function closeOverlay(id: string): void {
    window.$hsOverlayCollection
        ?.find((entry) => entry.element?.el?.id === id)
        ?.element.close();
}
