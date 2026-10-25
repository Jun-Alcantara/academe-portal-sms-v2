/** The sun's eight rays, around its centre at (5.2, 9). */
const RAYS = Array.from({ length: 8 }, (_, index) => {
    const angle = (index * Math.PI) / 4;
    const ray = (distance: number) => ({
        x: (5.2 + Math.cos(angle) * distance).toFixed(2),
        y: (9 + Math.sin(angle) * distance).toFixed(2),
    });

    return { from: ray(2.7), to: ray(3.9) };
});

/** One star in each corner of the white triangle. */
const STARS: [number, number][] = [
    [1.7, 2.2],
    [1.7, 15.8],
    [13.1, 9],
];

/**
 * The Philippine flag, small enough for the school's flagpole: 36 by 18,
 * the flag's own 1:2. A white equilateral triangle at the hoist holds a
 * golden sun of eight rays and three stars; blue above, red below.
 *
 * Blue is on top on purpose. That is the flag in peacetime; red on top
 * means a state of war.
 *
 * Its colours are the flag's own, fixed rather than the scheme's: the flag
 * is never recoloured to match. At night they are lifted a shade so the blue
 * does not vanish into the sky.
 */
export function PhilippineFlag() {
    return (
        <>
            <rect width="36" height="9" className="fill-blue-800 dark:fill-blue-700" />
            <rect y="9" width="36" height="9" className="fill-red-700 dark:fill-red-600" />
            <path d="M0 0 L15.6 9 L0 18Z" className="fill-white dark:fill-primary-50" />
            <circle cx="5.2" cy="9" r="2.1" className="fill-yellow-400 dark:fill-yellow-300" />
            <g strokeWidth="0.7" className="stroke-yellow-400 dark:stroke-yellow-300">
                {RAYS.map(({ from, to }) => (
                    <line key={`${to.x},${to.y}`} x1={from.x} y1={from.y} x2={to.x} y2={to.y} />
                ))}
            </g>
            <g className="fill-yellow-400 dark:fill-yellow-300">
                {STARS.map(([x, y]) => (
                    <path key={`${x},${y}`} d={starAt(x, y, 1.15)} />
                ))}
            </g>
        </>
    );
}

/** A five-pointed star centred on (x, y), point up. */
function starAt(x: number, y: number, radius: number): string {
    const points = Array.from({ length: 10 }, (_, index) => {
        const reach = index % 2 === 0 ? radius : radius * 0.42;
        const angle = -Math.PI / 2 + (index * Math.PI) / 5;

        return `${(x + Math.cos(angle) * reach).toFixed(2)} ${(y + Math.sin(angle) * reach).toFixed(2)}`;
    });

    return `M${points.join(' L')}Z`;
}
