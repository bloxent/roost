<?php

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Pterodactyl\Contracts\Extensions\ReplacesExtensionSettingFiles;
use Pterodactyl\Facades\Activity;
use Pterodactyl\Rules\ValidExtensionSettings;
use Pterodactyl\Services\Extensions\ExtensionRepository;
use Pterodactyl\Services\Extensions\ExtensionSettingFiles;
use Pterodactyl\Services\Extensions\ExtensionSettingValueGuard;
use Pterodactyl\Services\Themes\ThemeSetting;
use Roost\Content;
use Roost\Files;
use Roost\Look;
use Roost\Places;
use Roost\Shop;
use Roost\Versions;

// /api/admin/extensions/roost. The panel lets only root administrators in.
Route::put('/content', function (Request $request, ExtensionRepository $extensions) {
    $content = Content::check($request->all());
    [$people, $guest] = Content::split($content);
    $extensions->settings('roost')->setMany(['content' => $people, 'guest' => $guest]);

    return $content;
})->name('content');

// The colours and the layout. Checked with the panel's own rules for each kind of setting; what is not sent stays.
Route::patch('/look', function (Request $request, Look $look, Shop $shop) {
    $input = $request->validate(['settings' => ['bail', 'present', 'array', 'max:400', new ValidExtensionSettings]])['settings'];
    $definition = $look->definition();
    $values = Validator::make($input, $definition->validationRules())->validate();
    ExtensionSettingValueGuard::assertValues($values);
    $definition->update($values);
    Activity::event('admin:theme.settings')->property(['theme' => 'roost', 'settings' => array_keys($values)])->log();
    $shop->changed();

    return response()->noContent();
})->name('look');
// Pictures are kept by the panel as files, checked and cleaned as for any picture of a theme.
$picture = static function (Look $look, ReplacesExtensionSettingFiles $files, string $setting, ?UploadedFile $upload): array {
    abort_unless((Look::declared()[$setting]['type'] ?? null) === 'image', 404);
    $definition = $look->definition();
    $files->replace($definition, $setting, $upload);
    Activity::event($upload ? 'admin:theme.image' : 'admin:theme.image-clear')->property(['theme' => 'roost', 'setting' => $setting])->log();
    app(Shop::class)->changed();

    return ['value' => $definition->get(ThemeSetting::KEY_PREFIX.$setting)];
};
Route::post('/look/{setting}/image', function (Request $request, Look $look, ReplacesExtensionSettingFiles $files, string $setting) use ($picture) {
    $request->validate(['file' => ['required', 'file', 'max:'.ExtensionSettingFiles::MAX_KILOBYTES]]);

    return $picture($look, $files, $setting, $request->file('file'));
})->where('setting', '[a-zA-Z0-9]{1,48}')->name('look.picture');
Route::delete('/look/{setting}/image', fn (Look $look, ReplacesExtensionSettingFiles $files, string $setting) => $picture($look, $files, $setting, null))
    ->where('setting', '[a-zA-Z0-9]{1,48}')->name('look.picture.clear');

// Own icons and fonts. They are on the panel at once; a design names them by number.
Route::post('/files/{kind}', function (Request $request, Files $files, string $kind) {
    $request->validate(['file' => ['required', 'file', 'max:2048']]);
    [$number, $all] = $files->add($kind, $request->file('file'));

    return ['number' => $number, 'files' => $all];
})->whereIn('kind', ['icon', 'font'])->name('files.add');
Route::patch('/files/icon/{number}', fn (Request $request, Files $files, string $number) => ['files' => $files->paint($number, $request->validate(['paint' => ['required', 'boolean:strict']])['paint'])])
    ->where('number', '\d\d')->name('files.paint');
Route::delete('/files/{kind}/{number}', fn (Files $files, string $kind, string $number) => ['files' => $files->drop($kind, $number)])
    ->whereIn('kind', ['icon', 'font'])->where('number', '\d\d')->name('files.drop');

// Designs the owner keeps.
Route::get('/versions', fn (Versions $versions) => ['versions' => $versions->all()])->name('versions');
Route::get('/versions/{id}', fn (Versions $versions, string $id) => $versions->one($id))->where('id', '[0-9a-z]{26}')->name('versions.one');
Route::post('/versions', fn (Request $request, Versions $versions) => ['versions' => $versions->add($request->all(), $request->user()->username)])->name('versions.add');
Route::patch('/versions/{id}', fn (Request $request, Versions $versions, string $id) => ['versions' => $versions->rename($id, $request->validate(['name' => ['required', 'string', 'max:60']])['name'])])
    ->where('id', '[0-9a-z]{26}')->name('versions.rename');
Route::delete('/versions/{id}', fn (Versions $versions, string $id) => ['versions' => $versions->drop($id)])->where('id', '[0-9a-z]{26}')->name('versions.drop');

// Where the locations of the panel are. Not a part of the design, so neither a file of a design nor a kept one changes them.
Route::get('/places', fn () => ['places' => Places::all()])->name('places');
Route::put('/places', function (Request $request) {
    Places::keep($request->validate([
        'places' => ['present', 'array', 'list', 'max:500'],
        'places.*' => ['array:id,flag,name'],
        'places.*.id' => ['required', 'integer:strict', 'distinct:strict'],
        'places.*.flag' => ['nullable', 'string', 'regex:/^[a-z]{2}$/D'],
        'places.*.name' => ['nullable', 'string', 'max:40'],
    ])['places']);

    return ['places' => Places::all()];
})->name('places.keep');

// The shop that wears the same design.
Route::get('/shop', fn (Shop $shop) => $shop->about())->name('shop');
Route::post('/shop', fn (Shop $shop) => $shop->renew())->name('shop.new');
Route::delete('/shop', fn (Shop $shop) => $shop->leave())->name('shop.leave');
