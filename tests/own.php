<?php

// What people arrange for themselves, asked over the panel's own addresses: rights, order over pages, wrong questions, a dead machine.
// Only for a test panel with the people admin, friend, helper, stranger and many and the servers of tests/own-seed.php: docker exec -u nginx <panel> php /tmp/own.php
require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Cache;
use Pterodactyl\Facades\Extensions;
use Pterodactyl\Models\Backup;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;

$good = $bad = 0;
$say = function (string $what, bool $ok, mixed $more = '') use (&$good, &$bad): void {
    $ok ? $good++ : $bad++;
    echo $ok ? 'ok   ' : 'FAIL ', $what, $more === '' ? '' : ' ('.(is_string($more) ? $more : json_encode($more, JSON_UNESCAPED_UNICODE)).')', PHP_EOL;
};
$user = fn (string $name): User => User::query()->where('username', $name)->firstOrFail();
/** As a signed-in person in a browser: over the web server, with a session. The password of the test people is in PANEL_PASSWORD. */
$jars = [];
$ask = function (string $who, string $method, string $url, array $data = []) use (&$jars): array {
    $send = function (string $method, string $url, ?string $body, string $jar, array $more = []): array {
        $token = preg_match('/XSRF-TOKEN\s+(\S+)/', (string) @file_get_contents($jar), $m) ? urldecode($m[1]) : '';
        $curl = curl_init('http://127.0.0.1'.$url);
        $host = parse_url(config('app.url'), PHP_URL_HOST).':'.parse_url(config('app.url'), PHP_URL_PORT);
        curl_setopt_array($curl, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30, CURLOPT_HEADER => true,
            CURLOPT_HTTPHEADER => ["Host: $host", 'Accept: application/json', 'Content-Type: application/json', 'Referer: '.config('app.url').'/', "X-XSRF-TOKEN: $token", ...$more]] + ($body === null ? [] : [CURLOPT_POSTFIELDS => $body]));
        $began = microtime(true);
        $said = (string) curl_exec($curl);
        $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);

        // The cookies are written when the handle goes.
        return [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), substr($said, $size), (microtime(true) - $began) * 1000, strtolower(substr($said, 0, $size))];
    };
    if (! isset($jars[$who])) {
        $jars[$who] = tempnam('/tmp', 'jar');
        $send('GET', '/sanctum/csrf-cookie', null, $jars[$who]);
        if ($who !== '') {
            [$code] = $send('POST', '/auth/login', json_encode(['user' => $who, 'password' => getenv('PANEL_PASSWORD')]), $jars[$who]);
            $code === 200 || exit("Sign in as $who: $code".PHP_EOL);
        }
    }
    $page = $url === '/' || str_starts_with($url, '/server/');
    [$code, $body, $time, $heads] = $send($method, $url.($method === 'GET' && $data ? '?'.http_build_query($data) : ''), $method === 'GET' ? null : json_encode($data), $jars[$who], $page ? ['Accept: text/html', ...($data['heads'] ?? [])] : []);

    return [$code, $page ? $body : json_decode($body, true), $time, $heads];
};
/** What a page brings along about whoever opens it. */
$page = function (string $who) use ($ask): array {
    $html = $ask($who, 'GET', '/')[1];
    preg_match('/SiteConfiguration\s*=\s*(.+?);?\s*<\/script>/s', $html, $m);

    return json_decode(rtrim(trim($m[1] ?? ''), ';'), true)['roost'] ?? (isset($m[1]) ? [] : ['no configuration found']);
};
$own = '/api/client/extensions/roost';
$list = fn (string $who, int $page = 1, int $per = 50): array => array_map(fn (array $one): string => $one['attributes']['name'], $ask($who, 'GET', '/api/client', ['page' => $page, 'per_page' => $per])[1]['data'] ?? []);
$uuid = fn (string $name): string => Server::query()->where('name', $name)->value('uuid');
$keys = ['order', 'menu', 'pins', 'blur'];
foreach (User::all() as $one) {
    foreach ($keys as $key) {
        Extensions::settings('roost')->forUser($one)->set($key, null);
    }
}

Extensions::settings('roost')->set('places', []);
$usual = $list('many');
$say('without an order the list is the panel\'s', $usual[0] === 'Many 001' && count($usual) === 50, $usual[0]);
[$code] = $ask('many', 'PUT', "$own/order", ['servers' => [$uuid('Many 003'), $uuid('Many 001'), $uuid('Many 002')]]);
$say('three servers change places', $code === 204 && array_slice($list('many'), 0, 5) === ['Many 003', 'Many 001', 'Many 002', 'Many 004', 'Many 005'], array_slice($list('many'), 0, 5));
$ask('many', 'PUT', "$own/order", ['servers' => [$uuid('Many 120')], 'first' => true]);
$first = $list('many');
$third = $list('many', 3);
$say('one of the last page comes before all', array_slice($first, 0, 3) === ['Many 120', 'Many 003', 'Many 001'] && count($first) === 50, array_slice($first, 0, 3));
$say('the pages hold every server once', count(array_unique([...$first, ...$list('many', 2), ...$third])) === 120 && end($third) === 'Many 119');
$ask('many', 'PUT', "$own/order", ['servers' => [$uuid('Many 080'), $uuid('Many 070')]]);
$second = $list('many', 2);
$say('an order in a folder moves only what is in it', array_search('Many 080', $second) < array_search('Many 070', $second) && array_search('Many 071', $second) < array_search('Many 079', $second));
$say('nobody else\'s list changes', $list('admin') !== [] && ! in_array('Many 001', $list('friend'), true));
[$code] = $ask('stranger', 'PUT', "$own/order", ['servers' => [$uuid('Many 001')]]);
$say('a stranger\'s order with somebody else\'s server keeps nothing and tells nothing', $code === 204 && in_array(Extensions::settings('roost')->forUser($user('stranger'))->get('order'), [null, []], true));
[, $found] = $ask('many', 'GET', '/api/client', ['filter' => ['*' => 'Many 12']]);
$say('the search of the panel goes on', count($found['data'] ?? []) === 1);
[$code, , $time] = $ask('many', 'GET', '/api/client');
// What a request that does nothing takes on this machine right now: the rest is ours.
$plain = function () use ($ask): float {
    $times = array_map(fn () => $ask('many', 'GET', '/api/client/account')[2], range(1, 5));
    sort($times);

    return $times[2];
};
$empty = $plain();
$say('the ordered list is no slower', $time < $empty + 1200, round($time).' ms, a plain request '.round($empty).' ms');
[$code] = $ask('many', 'DELETE', "$own/order");
$say('as it was', $code === 204 && $list('many') === $usual);

foreach ([['order', ['servers' => 'x']], ['order', ['servers' => ['not-a-uuid']]], ['order', ['servers' => array_fill(0, 201, $uuid('Many 001'))]], ['pins', ['servers' => array_map(fn ($n) => $uuid(sprintf('Many %03d', $n)), range(1, 13))]], ['menu', ['order' => ["a\nb"], 'other' => []]], ['menu', ['order' => ['<b>'], 'other' => []]], ['menu', ['order' => array_map('strval', range(1, 121)), 'other' => []]], ['menu', ['other' => []]], ['blur', ['on' => 'yes']], ['blur', []]] as [$what, $data]) {
    [$code] = $ask('many', 'PUT', "$own/$what", $data);
    $say("a wrong question to $what is refused", $code === 422, $code);
}
foreach (['order' => 'PUT', 'pins' => 'PUT', 'menu' => 'PUT', 'blur' => 'PUT', 'signs' => 'GET', 'bar' => 'GET'] as $what => $method) {
    [$code] = $ask('', $method, "$own/$what");
    $say("nobody without an account gets to $what", $code === 401, $code);
}
$ask('many', 'PUT', "$own/menu", ['order' => ['files', 'group:network', 'group:own-Мир'], 'other' => ['activity']]);
$ask('many', 'PUT', "$own/blur", ['on' => true]);
$ask('many', 'PUT', "$own/pins", ['servers' => [$uuid('Many 005')]]);
$mine = $page('many');
$say('the page brings menu, pins and blur along', ($mine['menu']['other'] ?? 0) === ['activity'] && ($mine['blur'] ?? 0) === true && count($mine['pins'] ?? []) === 1, $mine);
$say('somebody who arranged nothing gets nothing more', $page('friend') === []);

[$code] = $ask('friend', 'PUT', '/api/admin/extensions/roost/places', ['places' => []]);
$say('only the owner sets places', $code === 403, $code);
// By the machines that stand there: a stand may call its locations as it likes.
[$here, $far] = [Node::query()->where('name', 'Real')->value('location_id'), Node::query()->where('name', 'Dead')->value('location_id')];
[$code, $said] = $ask('admin', 'PUT', '/api/admin/extensions/roost/places', ['places' => [['id' => $here, 'flag' => 'de', 'name' => null], ['id' => $far, 'flag' => 'jp', 'name' => 'Tokyo'], ['id' => 9999, 'flag' => 'fr', 'name' => 'Nowhere']]]);
$say('a place that does not exist is left out', $code === 200 && count(Extensions::settings('roost')->get('places')) === 2, $code);
[$code] = $ask('admin', 'PUT', '/api/admin/extensions/roost/places', ['places' => [['id' => $here, 'flag' => 'DEU', 'name' => null]]]);
$say('a wrong flag is refused', $code === 422, $code);
$say('people hear only of places they have a server in', array_keys($page('many')['places'] ?? []) === ['Real'] && ($page('stranger')['places'] ?? []) === []);

$framed = fn (string $who, array $heads): string => $ask($who, 'GET', '/', ['heads' => $heads])[3];
$say('a page opens in a window of the same panel', str_contains($framed('friend', ['Sec-Fetch-Dest: iframe', 'Sec-Fetch-Site: same-origin']), 'x-frame-options: sameorigin'));
$say('and in no page of another address', str_contains($framed('friend', ['Sec-Fetch-Dest: iframe', 'Sec-Fetch-Site: cross-site']), 'x-frame-options: deny') && str_contains($framed('friend', []), 'x-frame-options: deny'));
$say('nor without an account', str_contains($framed('', ['Sec-Fetch-Dest: iframe', 'Sec-Fetch-Site: same-origin']), 'x-frame-options: deny'));

$look = [$uuid('Survival'), $uuid('Skyblock'), $uuid('Many 001')];
Backup::query()->whereIn('server_id', Server::query()->whereIn('uuid', $look)->pluck('id'))->forceDelete();
$backup = fn (string $name, bool $ok) => Backup::query()->forceCreate(['server_id' => Server::query()->where('name', $name)->value('id'), 'uuid' => (string) Illuminate\Support\Str::uuid(), 'name' => 'b', 'ignored_files' => '[]', 'disk' => 'wings', 'is_successful' => $ok, 'completed_at' => now(), 'bytes' => 1]);
$backup('Survival', false);
$backup('Skyblock', false);
$signs = fn (string $who): array => $ask($who, 'GET', "$own/signs", ['servers' => $look])[1]['signs'] ?? ['?'];
$say('a failed backup is told to whoever may see backups', isset($signs('admin')[$look[0]]['backup'], $signs('admin')[$look[1]]['backup']), $signs('admin'));
$say('a helper hears only what their rights allow', array_keys($signs('helper')) === [$look[1]], $signs('helper'));
$say('a stranger hears nothing', $signs('stranger') === []);
$backup('Survival', true);
$say('a good backup after it ends that', ! isset($signs('admin')[$look[0]]['backup']));
Backup::query()->whereIn('server_id', Server::query()->whereIn('uuid', $look)->pluck('id'))->forceDelete();
$many = Server::query()->where('name', 'like', 'Many%')->limit(50)->pluck('uuid')->all();
[$code, , $time] = $ask('many', 'GET', "$own/signs", ['servers' => $many]);
[$code, , $second] = $ask('many', 'GET', "$own/signs", ['servers' => $many]);
$empty = $plain();
$say('signs of fifty servers', $code === 200 && $second < $empty + 700, round($time).' ms, then '.round($second).' ms, a plain request '.round($empty).' ms');

foreach (Node::query()->pluck('id') as $id) {
    Cache::forget("roost:node:$id");
    Cache::forget("roost:asking:$id");
}
$bar = [$uuid('Survival'), $uuid('Skyblock'), $uuid('Creative')];
[$code, $said, $time] = $ask('admin', 'GET', "$own/bar", ['servers' => $bar]);
$say('the bar with a dead machine answers in time, in the order asked for', $code === 200 && array_column($said['servers'], 'uuid') === $bar && $time < 6000, round($time).' ms');
$say('states of the living machine are there, of the dead one none', $said['servers'][0]['state'] !== null && $said['servers'][1]['state'] === null, array_column($said['servers'], 'state'));
[, , $time] = $ask('admin', 'GET', "$own/bar", ['servers' => $bar]);
$empty = $plain();
$say('the next one asks no machine', $time < $empty + 700, round($time).' ms, a plain request '.round($empty).' ms');
[, $said] = $ask('stranger', 'GET', "$own/bar", ['servers' => $bar]);
$say('a stranger gets no names', $said['servers'] === []);
[, $said] = $ask('helper', 'GET', "$own/bar", ['servers' => $bar]);
$say('a helper gets theirs', array_column($said['servers'], 'name') === ['Survival', 'Skyblock']);

foreach (User::all() as $one) {
    foreach ($keys as $key) {
        Extensions::settings('roost')->forUser($one)->set($key, null);
    }
}
Extensions::settings('roost')->set('places', []);
array_map(unlink(...), $jars);
echo "$good good, $bad bad", PHP_EOL;
exit($bad ? 1 : 0);
