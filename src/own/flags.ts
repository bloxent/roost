/**
 * Flags, drawn by hand from a few shapes in our own flat way: 24 by 16, no shine, no wave. A flag with a cross in it is not drawn. There, and where a flag
 * is too fine for this size, stand the two letters of the country on its colours.
 *
 * "h": bands from top to bottom, "v": from left to right, each a colour with an optional share, "f:2". Then come shapes: "o" a disc (colour x y r),
 * "s" a star (colour x y r), "t" a triangle at the side (colour width), "b" a box (colour x y w h), "m" a moon (colour x y r, ground), "p" a path (colour d).
 */
const inks: Record<string, string> = { w: '#ffffff', k: '#1c1c1c', r: '#d52b36', R: '#a3162a', b: '#1f4fa3', B: '#12275c', c: '#5fb3e4', y: '#ffcf2e', g: '#1c8a4d', G: '#0d5c3a', o: '#f28a2e', n: '#7a4a24' };
export const flags: Readonly<Record<string, string>> = {
    ae: 'h g w k|b r 0 0 6 16', am: 'h r b o', ar: 'h c w c|o y 12 8 1.9', at: 'h r w r', az: 'h c r g|m w 11.4 8 2.4 r|s w 14 8 1.3', ba: 'h b|p y M7,0H19V16z', bd: 'h G|o r 10.8 8 4.4', be: 'v k y r', bg: 'h w g r', bh: 'h r|p w M0,0H7L10,1.6 7,3.2 10,4.8 7,6.4 10,8 7,9.6 10,11.2 7,12.8 10,14.4 7,16H0z',
    bo: 'h r y g', br: 'h g|p y M12,2L21.5,8 12,14 2.5,8z|o b 12 8 3.2', by: 'h r:2 g|b w 0 0 2.6 16', ca: 'v r w:2 r|p r M12,3l1.3,2.4 1.6,-.8 -.5,3 1.9,-1 .4,1.4 -2.7,2.1H12.4V13h-.8V10.1H10L7.3,8l.4,-1.4 1.9,1 -.5,-3 1.6,.8z', cl: 'h w r|b b 0 0 8 8|s w 4 4 2.1', cn: 'h r|s y 4.6 5 2.8|s y 9 2.4 1|s y 10.6 4.4 1|s y 10.6 7 1|s y 9 9 1',
    co: 'h y:2 b r', cr: 'h b w r:2 w b', cu: 'h b w b w b|t r 9|s w 3.4 8 2', cz: 'h w r|t b 11', de: 'h k r y', dz: 'v g w|m r 12 8 3.4 w|s r 13.8 8 1.7', ec: 'h y:2 b r', ee: 'h b k w', eg: 'h r w k|o y 12 8 1.6', es: 'h r y:2 r', fr: 'v b w r', ga: 'h g y b', gh: 'h r y g|s k 12 8 2.4',
    gt: 'v c w c', hk: 'h r|o w 12 6 2|o w 14 7.5 2|o w 13.2 9.8 2|o w 10.8 9.8 2|o w 10 7.5 2|o r 12 8.1 1', hn: 'h c w c|s c 12 8 1.6', hu: 'h r w g', id: 'h r w', ie: 'v g w o', il: 'h w|b b 0 1.8 24 2|b b 0 12.2 24 2|p b M12,4.7L14.9,9.6H9.1zM12,11.3L9.1,6.4H14.9z', in: 'h o w g|o b 12 8 1.9|o w 12 8 1.2|o b 12 8 .5',
    iq: 'h r w k|b g 7.5 7.2 9 1.6', ir: 'h g w r|o r 12 8 1.6', it: 'v g w r', jo: 'h k w g|t r 11|s w 3.8 8 1.4', jp: 'h w|o r 12 8 4.4', ke: 'h k:4 w r:4 w G:4|p r M12,3.4c2.6,2.8 2.6,6.4 0,9.2c-2.6,-2.8 -2.6,-6.4 0,-9.2z', kw: 'h g w r|p k M0,0L6,5.33V10.67L0,16z', kz: 'h c|o y 12 7 3.2|p y M6.5,10.4c3.4,2.6 7.6,2.6 11,0c-2.2,4 -8.8,4 -11,0z',
    lb: 'h r w:2 r|p g M12,4.2L15.6,11.2H8.4z', lt: 'h y g r', lu: 'h r w c', lv: 'h R:2 w R:2', ly: 'h r k:2 g|m w 11.4 8 2.2 k|s w 13.8 8 1.1', ma: 'h r|p G M12,3.8L14.5,11.4 8,6.7H16L9.5,11.4z', mc: 'h r w', mn: 'v r b r|b y 3 4 2 8', mx: 'v g w r|o n 12 8 1.9',
    my: 'h r w r w r w r w|b B 0 0 12 8|m y 5 4 2.6 B|s y 8.4 4 1.7', ng: 'v g w g', nl: 'h r w b', pa: 'h w|b r 12 0 12 8|b b 0 8 12 8|s b 6 4 2|s r 18 12 2', pe: 'v r w r', ph: 'h b r|t w 11|o y 3.8 8 1.8', pk: 'v w g:3|m w 14.6 8 3.6 g|s w 16.8 6.4 1.4', pl: 'h w r', ps: 'h k w g|t r 9', pt: 'v g:2 r:3|o y 9.6 8 2.9|o r 9.6 8 1.6',
    py: 'h r w b|o g 12 8 1.5', qa: 'h R|p w M0,0H7L10,1.6 7,3.2 10,4.8 7,6.4 10,8 7,9.6 10,11.2 7,12.8 10,14.4 7,16H0z', ro: 'v b y r', rs: 'h r b w|o w 8.4 7 1.8|o r 8.4 7 1.1', ru: 'h w b r', sa: 'h g|b w 5 10.2 14 1.1|b w 6 5 12 3', sg: 'h r w|m w 5 4 2.5 r|s w 8.2 4 1.3', si: 'h w b r|p b M4,2.6h4.4V6.6L6.2,8.6 4,6.6z', sn: 'v g y r|s g 12 8 2', sy: 'h g w k|s r 8 8 1.7|s r 12 8 1.7|s r 16 8 1.7',
    th: 'h r w b:2 w r', tn: 'h r|o w 12 8 4.3|m r 11.7 8 2.6 w|s r 13 8 1.5', tr: 'h r|m w 9 8 4 r|s w 13.6 8 1.9', tw: 'h r|b B 0 0 12 8|o w 6 4 2.2', ua: 'h c y', us: 'h r w r w r w r w r|b B 0 0 10.6 8.9|s w 2.8 2.6 1.1|s w 7.6 2.6 1.1|s w 5.2 4.5 1.1|s w 2.8 6.4 1.1|s w 7.6 6.4 1.1', uy: 'h w c w c w|b w 0 0 9.6 9.6|o y 4.8 4.8 2.4', uz: 'h c w g|m w 4 2.7 1.7 c', ve: 'h y b r|s w 12 8 1.2',
    vn: 'h r|s y 12 8 3.9', ye: 'h r w k',
};
/** Colours behind the letters of a country whose flag is not drawn: the ground, and the letters on it. */
const grounds: Readonly<Record<string, readonly [string, string]>> = {
    ch: ['r', 'w'], dk: ['r', 'w'], fi: ['w', 'b'], ge: ['w', 'r'], gb: ['B', 'w'], gr: ['b', 'w'], is: ['b', 'w'], no: ['r', 'w'], se: ['b', 'y'], au: ['B', 'w'], nz: ['B', 'w'], sk: ['b', 'w'], hr: ['r', 'w'], md: ['b', 'y'], mt: ['r', 'w'], do: ['b', 'w'], za: ['g', 'w'], kr: ['w', 'B'], cy: ['w', 'o'], al: ['r', 'k'], me: ['r', 'y'], pr: ['r', 'w'], jm: ['g', 'y'], mk: ['r', 'y'],
};
/** Every country there is, by its two letters. */
export const countries =
    'ad ae af ag ai al am ao ar at au aw az ba bb bd be bf bg bh bi bj bm bn bo br bs bt bw by bz ca cd cf cg ch ci cl cm cn co cr cu cv cw cy cz de dj dk dm do dz ec ee eg er es et fi fj fo fr ga gb gd ge gf gg gh gi gl gm gn gp gq gr gt gu gw gy hk hn hr ht hu id ie il im in iq ir is it je jm jo jp ke kg kh ki km kn kp kr kw ky kz la lb lc li lk lr ls lt lu lv ly ma mc md me mg mk ml mm mn mo mq mr mt mu mv mw mx my mz na nc ne ng ni nl no np nz om pa pe pf pg ph pk pl pr ps pt pw py qa re ro rs ru rw sa sc sd se sg si sk sl sm sn so sr ss sv sy sz td tg th tj tl tm tn to tr tt tw tz ua ug us uy uz va vc ve vg vi vn vu ws ye za zm zw'.split(' ');

export type Shape = { readonly d: string; readonly fill: string };
const n = (value: number) => Number(value.toFixed(2));
const disc = (x: number, y: number, r: number) => `M${n(x - r)},${y}a${r},${r} 0 1 0 ${n(2 * r)},0a${r},${r} 0 1 0 ${n(-2 * r)},0z`;
const star = (x: number, y: number, r: number) =>
    `M${Array.from({ length: 10 }, (_, i) => {
        const far = i % 2 ? r * 0.4 : r;
        const turn = (Math.PI * i) / 5 - Math.PI / 2;
        return `${n(x + far * Math.cos(turn))},${n(y + far * Math.sin(turn))}`;
    }).join('L')}z`;

/** The shapes of a flag in a box of 24 by 16, or null when only letters stand for it. */
export function drawn(code: string): Shape[] | null {
    if (!Object.hasOwn(flags, code)) return null;
    const [ground, ...more] = flags[code].split('|');
    const [way, ...bands] = ground.split(' ');
    const sizes = bands.map((band) => Number(band.split(':')[1] ?? 1));
    const all = sizes.reduce((sum, one) => sum + one, 0);
    let at = 0;
    const shapes: Shape[] = bands.map((band, i) => {
        const long = way === 'h' ? 16 : 24;
        const [from, size] = [(at / all) * long, (sizes[i] / all) * long];
        at += sizes[i];
        return { fill: inks[band[0]], d: way === 'h' ? `M0,${n(from)}H24V${n(from + size)}H0z` : `M${n(from)},0H${n(from + size)}V16H${n(from)}z` };
    });
    for (const one of more) {
        const [kind, ink, ...rest] = one.split(' ');
        const [a, b, c, d] = rest.map(Number);
        const fill = inks[ink];
        if (kind === 'o') shapes.push({ fill, d: disc(a, b, c) });
        else if (kind === 's') shapes.push({ fill, d: star(a, b, c) });
        else if (kind === 't') shapes.push({ fill, d: `M0,0L${a},8 0,16z` });
        else if (kind === 'b') shapes.push({ fill, d: `M${a},${b}h${c}v${d}h${-c}z` });
        else if (kind === 'm') shapes.push({ fill, d: disc(a, b, c) }, { fill: inks[rest[3]], d: disc(a + c * 0.32, b, c * 0.8) });
        else shapes.push({ fill, d: rest.join(' ') });
    }
    return shapes;
}
export const lettersOf = (code: string): { ground: string; ink: string } | null => (Object.hasOwn(grounds, code) ? { ground: inks[grounds[code][0]], ink: inks[grounds[code][1]] } : null);
