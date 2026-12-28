// node --experimental-strip-types tests/flags.mjs: no flag that bears a cross is ever drawn, and every other country has a flag or its letters.
import assert from 'node:assert/strict';
import { countries, drawn, flags, lettersOf } from '../src/own/flags.ts';

// In the field, in a corner or in the arms: all of these stand as two letters.
const crossed = 'ad ag ai as au bi bm bv ch ck dk dm do fi fj fk fo gb ge gg gi gl gr gs hm hr im io is je jm ky md me ms mt nf no nu nz pn sh sj sk sm tc to tv va vg vi se ax aq'.split(' ');
for (const code of crossed) assert.equal(drawn(code), null, `${code} is drawn`);
// The arms of Serbia bear one: they are left out, only a plain disc stands there.
assert.ok(!flags.rs.includes('|p') && !flags.rs.includes('|b'), 'rs');
for (const code of Object.keys(flags)) assert.ok(countries.includes(code), `${code} is no country`);
for (const code of Object.keys(flags)) {
    // A band down and a band across, both through the middle of the other: that would be a cross.
    const boxes = flags[code].split('|').slice(1).filter((one) => one.startsWith('b ')).map((one) => one.split(' ').slice(2).map(Number));
    for (const [x, y, w, h] of boxes) for (const [a, b, c, d] of boxes) assert.ok(!(w > h * 1.5 && d > c * 1.5 && a > x && a + c < x + w && y > b && y + h < b + d), `${code} has a cross`);
    assert.ok(drawn(code).every(({ d, fill }) => /^#/.test(fill) && !/NaN|undefined/.test(d)), `${code} is broken`);
}
assert.ok(countries.filter((code) => !drawn(code)).every((code) => lettersOf(code) === null || lettersOf(code).ground !== lettersOf(code).ink));
console.log(`flags: ${Object.keys(flags).length} drawn, ${countries.length - Object.keys(flags).length} as letters, fine`);
