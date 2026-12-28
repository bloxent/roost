<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Extensions\ExtensionRepository;
use Roost\Bar;
use Roost\Mine;
use Roost\Signs;

// /api/client/extensions/roost/folders: how somebody sorts their own list of servers. Everybody only ever sees and changes their own.
Route::get('/folders', fn (Request $request, ExtensionRepository $extensions) => ['folders' => $extensions->settings('roost')->forUser($request->user())->get('folders', [])])->name('folders');
Route::put('/folders', function (Request $request, ExtensionRepository $extensions) {
    ['folders' => $folders] = $request->validate([
        'folders' => ['present', 'array', 'list', 'max:30'],
        'folders.*' => ['array:id,name,icon,servers'],
        'folders.*.id' => ['required', 'string', 'regex:/^[a-z0-9]{4,24}$/D', 'distinct:strict'],
        'folders.*.name' => ['required', 'string', 'max:40'],
        'folders.*.icon' => ['nullable', 'string', 'regex:/^[a-z][a-z0-9-]{0,63}$/D'],
        'folders.*.servers' => ['present', 'array', 'list', 'max:300'],
        'folders.*.servers.*' => ['required', 'string', 'uuid', 'distinct:strict'],
    ]);
    // Only servers this person can open are kept, so the list never tells whether another one exists.
    $user = $request->user();
    $asked = array_unique(array_merge(...array_column($folders, 'servers')));
    $servers = Server::query()->whereIn('uuid', $asked)->with('subusers')->get()
        ->filter(fn (Server $server): bool => $user->root_admin || $server->owner_id === $user->id || $server->subusers->contains('user_id', $user->id))->pluck('uuid')->all();
    $folders = array_map(fn (array $one): array => ['servers' => array_values(array_intersect($one['servers'], $servers))] + $one, $folders);
    $extensions->settings('roost')->forUser($user)->set('folders', $folders);

    return ['folders' => $folders];
})->name('folders.keep');

// What else people arrange for themselves. Each has an address of its own, so that two open pages never write over each other.
$servers = static fn (Request $request, int $most): array => $request->validate(['servers' => ['present', 'array', 'list', "max:$most"], 'servers.*' => ['required', 'string', 'uuid', 'distinct:strict']])['servers'];
Route::put('/order', function (Request $request, Mine $mine) use ($servers) {
    $first = $request->validate(['first' => ['sometimes', 'boolean:strict']])['first'] ?? false;
    $mine->move($request->user(), $servers($request, 200), $first);

    return response()->noContent();
})->name('order');
Route::delete('/order', function (Request $request, Mine $mine) {
    $mine->set($request->user(), 'order', []);

    return response()->noContent();
})->name('order.clear');
Route::put('/pins', function (Request $request, Mine $mine) use ($servers) {
    $mine->set($request->user(), 'pins', $servers($request, 12));

    return response()->noContent();
})->name('pins');
Route::put('/menu', function (Request $request, Mine $mine) {
    $entry = ['required', 'string', 'regex:/^[^\p{C}<>"]{1,90}$/uD', 'distinct:strict'];
    $menu = $request->validate(['order' => ['present', 'array', 'list', 'max:120'], 'order.*' => $entry, 'other' => ['present', 'array', 'list', 'max:120'], 'other.*' => $entry]);
    $mine->set($request->user(), 'menu', $menu['order'] === [] && $menu['other'] === [] ? null : $menu);

    return response()->noContent();
})->name('menu');
Route::put('/blur', function (Request $request, Mine $mine) {
    $mine->set($request->user(), 'blur', $request->validate(['on' => ['required', 'boolean:strict']])['on']);

    return response()->noContent();
})->name('blur');

// One answer for a whole list of servers: who needs somebody, and how many people are on. The names and states of the bar in another.
Route::get('/signs', fn (Request $request) => ['signs' => (object) Signs::of($request->user(), $servers($request, 100))])->name('signs');
Route::get('/bar', fn (Request $request) => ['servers' => Bar::of($request->user(), $servers($request, 20))])->name('bar');
