<?php

use Illuminate\Support\Facades\Route;
use Roost\GamePictures;
use Roost\Shop;

// /extensions/roost, open to everybody. None of them needs a session, so no cookie comes with the answers.
Route::withoutMiddleware('web')->group(function (): void {
    Route::get('/game/{app}/{kind}', fn (int $app, string $kind) => GamePictures::answer($app, $kind))->where(['app' => '\d{1,8}', 'kind' => 'hero|tall|logo|wide'])->middleware('throttle:roost-pictures');
    // From the shop, signed with the secret of both. Everything else is refused before it is read.
    Route::post('/shop', [Shop::class, 'ask'])->middleware('throttle:roost-shop');
    Route::post('/change', [Shop::class, 'change'])->middleware('throttle:roost-shop');
    Route::post('/choose', [Shop::class, 'choose'])->middleware('throttle:roost-shop');
});
