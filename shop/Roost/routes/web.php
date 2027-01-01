<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Paymenter\Extensions\Others\Roost\App;
use Paymenter\Extensions\Others\Roost\GamePictures;
use Paymenter\Extensions\Others\Roost\Loupe;
use Paymenter\Extensions\Others\Roost\Owner;
use Paymenter\Extensions\Others\Roost\Versions;
use Paymenter\Extensions\Others\Roost\Web;

// Files of the design: no session, no cookie, kept by the browser for good. A new build has a new address.
Route::get('/roost/file/{version}/{name}', [Web::class, 'file'])->where(['version' => '[0-9a-f]{10}', 'name' => '(?:shop\.(?:css|js)|admin\.css|fonts/[A-Za-z0-9._-]{1,120}\.woff2|loupe/[A-Za-z0-9._-]{1,120}\.(?:css|js|woff2))'])->name('roost.file');
Route::get('/roost/game/{app}/{kind}', fn (int $app, string $kind) => GamePictures::answer($app, $kind))->where(['app' => '\d{1,8}', 'kind' => 'hero|tall|logo|wide'])->middleware('throttle:roost-pictures')->name('roost.game');
// The panel says that its design changed. The message only makes us ask the panel, at the address we already know.
Route::post('/roost/changed', [Web::class, 'changed'])->middleware('throttle:roost-panel')->name('roost.changed');
Route::middleware('web')->group(function (): void {
    Route::get('/roost/app.webmanifest', [App::class, 'card'])->name('roost.app');
    Route::get('/roost/app.svg', [App::class, 'drawn'])->name('roost.app.picture');
});
Route::middleware(['web', 'auth'])->group(function (): void {
    Route::post('/roost/face', [Web::class, 'face'])->middleware('throttle:roost-face')->name('roost.face');
    Route::get('/roost/designs', [Web::class, 'designs'])->name('roost.designs');
    Route::post('/roost/designs', [Web::class, 'choose'])->name('roost.choose');
    Route::post('/roost/fetch', [Web::class, 'fetch'])->name('roost.fetch');
    // Loupe. The addresses under it are those of the panel (routes/admin.php there), so that the same files ask both.
    Route::prefix('/roost/loupe')->middleware(Owner::class)->group(function (): void {
        Route::get('/', [Loupe::class, 'page'])->name('roost.loupe');
        Route::patch('/look', [Loupe::class, 'look']);
        Route::put('/content', [Loupe::class, 'content']);
        Route::match(['POST', 'DELETE'], '/look/{setting}/image', [Loupe::class, 'picture'])->where('setting', '[a-zA-Z0-9]{1,48}');
        Route::get('/versions', fn (Versions $versions) => ['versions' => $versions->all()]);
        Route::get('/versions/{id}', fn (Versions $versions, string $id) => $versions->one($id))->where('id', '[0-9a-z]{26}');
        Route::post('/versions', fn (Request $request, Versions $versions) => ['versions' => $versions->add($request->all(), (string) $request->user()->name)]);
        Route::patch('/versions/{id}', fn (Request $request, Versions $versions, string $id) => ['versions' => $versions->rename($id, $request->validate(['name' => ['required', 'string', 'max:60']])['name'])])->where('id', '[0-9a-z]{26}');
        Route::delete('/versions/{id}', fn (Versions $versions, string $id) => ['versions' => $versions->drop($id)])->where('id', '[0-9a-z]{26}');
    });
});
