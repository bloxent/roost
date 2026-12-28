import { addressesIn } from './addresses';

/**
 * The console is a picture of letters, drawn one by one into lines of the same height. Whoever draws them is listened to: when a line is done, and before
 * the browser shows it, a bar covers every address in it.
 */
interface Line {
    readonly letters: { text: string; x: number }[];
    height: number;
    ground: string;
}
const done = new WeakSet<HTMLCanvasElement>();

/** Where addresses stand in lines that may go on in the next one: which line, from which letter to which. */
export function covered(lines: readonly (readonly { text: string }[])[], wide: number): { line: number; from: number; to: number }[] {
    const found: { line: number; from: number; to: number }[] = [];
    for (let first = 0; first < lines.length; ) {
        let last = first;
        // A line full to its end goes on below.
        while (wide > 0 && last + 1 < lines.length && lines[last].length >= wide && lines[last][wide - 1].text.trim()) last++;
        const spots: { line: number; at: number }[] = [];
        let text = '';
        for (let line = first; line <= last; line++)
            lines[line].forEach((one, at) => {
                text += one.text;
                for (let n = 0; n < one.text.length; n++) spots.push({ line, at });
            });
        for (const [from, to] of addressesIn(text)) {
            let open = spots[from];
            for (let n = from + 1; n <= to; n++)
                if (n === to || spots[n].line !== open.line) {
                    found.push({ line: open.line, from: open.at, to: spots[n - 1].at });
                    open = spots[n];
                }
        }
        first = last + 1;
    }
    return found;
}

export function veilCanvas(canvas: HTMLCanvasElement): () => void {
    const pen = canvas.getContext('2d');
    if (!pen || done.has(canvas)) return () => undefined;
    done.add(canvas);
    const lines = new Map<number, Line>();
    let line: Line | null = null;
    let waits = false;
    let step = 0;
    const { fillRect, fillText } = CanvasRenderingContext2D.prototype;
    const cover = () => {
        waits = false;
        if (!step) return;
        const wide = Math.round(canvas.clientWidth / step);
        const all = [...lines].sort(([a], [b]) => a - b);
        pen.save();
        pen.globalAlpha = 1;
        for (const { line: n, from, to } of covered(all.map(([, one]) => one.letters), wide)) {
            const [y, { letters, height, ground }] = all[n];
            const [x, width] = [letters[from].x, letters[to].x - letters[from].x + step];
            pen.fillStyle = ground;
            fillRect.call(pen, x, y, width, height);
            pen.fillStyle = 'rgb(128 128 128 / 0.45)';
            fillRect.call(pen, x, y + height * 0.2, width, height * 0.6);
        }
        pen.restore();
    };
    pen.fillRect = (x, y, width, height) => {
        fillRect.call(pen, x, y, width, height);
        if (x !== 0 || width < canvas.clientWidth - 1) return;
        line = { letters: [], height, ground: String(pen.fillStyle) };
        lines.set(y, line);
    };
    pen.fillText = (text, x, y, most) => {
        if (most === undefined) fillText.call(pen, text, x, y);
        else fillText.call(pen, text, x, y, most);
        if (!line) return;
        const before = line.letters.at(-1);
        if (before && x > before.x) step = step ? Math.min(step, x - before.x) : x - before.x;
        line.letters.push({ text, x });
        if (waits) return;
        waits = true;
        queueMicrotask(cover);
    };
    // Another size begins with an empty picture.
    const sized = new ResizeObserver(() => {
        for (const y of lines.keys()) if (y >= canvas.clientHeight) lines.delete(y);
    });
    sized.observe(canvas);
    return () => {
        sized.disconnect();
        done.delete(canvas);
        delete (pen as Partial<CanvasRenderingContext2D>).fillRect;
        delete (pen as Partial<CanvasRenderingContext2D>).fillText;
    };
}
