import { ROOF_DARK, WINDOW, WINDOW_LINE } from './paint';

/**
 * One tall window of the schoolhouse, its panes in a capiz grid with a sill
 * under it. The panes glow amber at night, as if someone is working late.
 */
export function CapizWindow({ x }: { x: number }) {
    return (
        <>
            <rect x={x} y="82" width="14" height="24" rx="1" className={WINDOW} />
            <path d={`M${x + 7} 82v24M${x} 90h14M${x} 98h14`} strokeWidth="0.8" className={WINDOW_LINE} />
            <rect x={x - 1.5} y="106" width="17" height="2.2" rx="1" className={ROOF_DARK} />
        </>
    );
}
