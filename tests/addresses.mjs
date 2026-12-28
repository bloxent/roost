// node --experimental-strip-types tests/addresses.mjs: what the blur takes for an address, and what it leaves alone.
import assert from 'node:assert';
import { addressesIn, learn, learnFrom } from '../src/own/addresses.ts';

const found = (text) => addressesIn(text).map(([from, to]) => text.slice(from, to));
const hidden = {
    '10.0.0.4': ['10.0.0.4'],
    'join 203.0.113.7:25565 now': ['203.0.113.7:25565'],
    '10.0.0.0/8, 192.168.1.1.': ['10.0.0.0/8', '192.168.1.1'],
    '[2001:db8::1]:2222': ['[2001:db8::1]:2222'],
    'fe80::1ff:fe23:4567:890a': ['fe80::1ff:fe23:4567:890a'],
    '2001:0db8:0000:0000:0000:ff00:0042:8329': ['2001:0db8:0000:0000:0000:ff00:0042:8329'],
    'play.example.test:25565': ['play.example.test:25565'],
    'localhost:8080': ['localhost:8080'],
    'العنوان ‏10.1.2.3 هنا': ['10.1.2.3'],
    'someone@example.test wrote': ['someone@example.test'],
    'مثال.إختبار:2222': ['مثال.إختبار:2222'],
    '/10.242.52.1:51234 logged in': ['10.242.52.1:51234'],
    'sftp://admin.6d16b3b5@10.1.1.1:2022': ['10.1.1.1:2022'],
};
const plain = ['version 26.4.1', '12:30:45', '[23:58:42] [Server thread/INFO]: Done (1.0s)!', '1.2.3.4.5', '999.1.1.1', 'server.properties', 'a::b'.slice(0, 1), 'minecraft:stone', 'x: 12, y: 64', '50 % of 512 MiB', 'std::vector', '2026-12-26 14:05'];
for (const [text, want] of Object.entries(hidden)) assert.deepStrictEqual(found(text), want, text);
for (const text of plain) assert.deepStrictEqual(found(text), [], text);
assert.deepStrictEqual(found('mc.example.org is up'), []);
assert.deepEqual(addressesIn('#2 node7.example.org'), []);
assert.ok(learnFrom({ data: [{ attributes: { name: 'v1.2 Berlin', fqdn: 'node7.example.org' } }] }) && !learnFrom({ data: [{ attributes: { fqdn: 'node7.example.org', name: 'other.example.org' } }] }));
assert.deepEqual(addressesIn('#2 node7.example.org'), [[3, 20]]);
assert.ok(learn('mc.example.org:25565') && !learn('mc.example.org'));
assert.deepStrictEqual(found('MC.example.org is up, xmc.example.org is not it'), ['MC.example.org']);
const long = 'a.'.repeat(50_000);
const began = performance.now();
addressesIn(long), addressesIn('1:'.repeat(50_000)), addressesIn('9'.repeat(100_000) + '.'), addressesIn(`${'a-'.repeat(50_000)}.`);
assert.ok(performance.now() - began < 1500, `long texts take ${Math.round(performance.now() - began)} ms`);
console.log(`addresses: ${Object.keys(hidden).length} hidden, ${plain.length} left alone, long texts in ${Math.round(performance.now() - began)} ms, fine`);
