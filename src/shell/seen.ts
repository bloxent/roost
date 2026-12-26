import { useEffect, useReducer, useRef } from 'react';

/**
 * A tab that lies behind another window may stay "visible" and still get no frames. Whatever moves there never ends: the browser keeps every
 * movement that was started until it draws again, and looks through all of them at every measurement. A server sends its numbers once a second,
 * so after some hours such a tab would keep a whole processor core busy. So the parts that move wait with new numbers until the last ones were drawn.
 */
let undrawn = false;
const waiting = new Set<() => void>();

function drawn(): void {
    undrawn = false;
    const all = [...waiting];
    waiting.clear();
    for (const one of all) one();
}
function ask(): void {
    if (undrawn) return;
    undrawn = true;
    requestAnimationFrame(drawn);
}

/** The value itself while the browser draws. While it does not, the last one that could be drawn; the newest one follows with the first frame. */
export function useSeen<T>(value: T): T {
    const shown = useRef(value);
    const [, again] = useReducer((n: number) => n + 1, 0);
    if (!undrawn) shown.current = value;
    useEffect(() => {
        if (!Object.is(shown.current, value)) waiting.add(again);
        ask();
    }, [value]);
    useEffect(() => () => void waiting.delete(again), []);
    return shown.current;
}
