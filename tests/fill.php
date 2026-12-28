<?php

// Changes every one of the settings of a panel that has an older Roost, the way the panel's own page does it, keeps a design,
// and arranges what an owner arranges in Loupe: moved blocks, own words, links, icons, worlds, folders, a part taken away. Prints what it saved. Run inside a test panel: php fill.php
require '/app/vendor/autoload.php';
(require '/app/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$themes = app(Pterodactyl\Services\Themes\ThemeRepository::class);
$manifest = $themes->installed()->get('roost');
// Until 2.3.1 the settings stood in extension.json, since then Roost keeps them itself.
$own = count((array) $manifest->theme->settings) === 0;
$settings = $own ? array_map(fn (array $one): object => (object) ($one + ['maxLength' => 300]), Roost\Look::declared()) : $manifest->theme->settings;
$definition = $own ? app(Roost\Look::class)->definition() : $themes->settings($manifest);
count($settings) >= 248 || exit('This panel does not have a Roost with its settings.'.PHP_EOL);

$values = $pictures = [];
foreach ($settings as $key => $one) {
    $seed = crc32($key);
    if ($one->type === 'color') {
        $values[$key] = '#'.substr(md5($key), 0, 6);
    } elseif ($one->type === 'select') {
        $options = array_keys($one->options);
        $values[$key] = $options[(array_search($one->default, $options, true) + 1) % count($options)];
    } elseif ($one->type === 'toggle') {
        $values[$key] = ! $one->default;
    } elseif ($one->type === 'number') {
        $steps = (int) round(($one->max - $one->min) / $one->step);
        $value = round($one->min + ($seed % ($steps + 1)) * $one->step, 4);
        if (abs($value - $one->default) < 1e-6) {
            $value = round(abs($value - $one->max) < 1e-6 ? $one->min : $value + $one->step, 4);
        }
        $values[$key] = $value == (int) $value ? (int) $value : $value;
    } elseif ($one->type === 'text') {
        // What would leave a style or a tag if it were not escaped, and right-to-left words.
        $values[$key] = mb_substr("\"';}</style><script>x</script> مرحبا \\ $key", 0, $one->maxLength);
    } else {
        $pictures[] = $key;
    }
}
Illuminate\Support\Facades\Validator::make($values, $definition->validationRules())->validate();
$definition->update($values);

$files = app(Pterodactyl\Contracts\Extensions\ReplacesExtensionSettingFiles::class);
foreach ($pictures as $at => $key) {
    $path = tempnam('/tmp', 'pic');
    if ($at === 0) {
        file_put_contents($path, '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="40"><rect width="64" height="40" fill="#2a7"/></svg>');
    } else {
        $image = imagecreatetruecolor(64, 40);
        imagefill($image, 0, 0, imagecolorallocate($image, ($at * 41) % 256, ($at * 97) % 256, ($at * 173) % 256));
        imagepng($image, $path);
    }
    $files->replace($definition, $key, new Illuminate\Http\UploadedFile($path, $at === 0 ? 'p.svg' : 'p.png', null, null, true));
}

$plain = array_filter($values, fn (mixed $value): bool => $value !== null);
$block = fn (string $id, string $kind, int $w, int $h, array $more = []): array => ['id' => $id, 'kind' => $kind, 'w' => $w, 'h' => $h] + $more;
$content = Roost\Content::check(array_replace(Roost\Content::EMPTY, [
    'boards' => [
        'home' => [$block('welcome', 'text', 8, 0, ['title' => 'Hello', 'text' => 'Moved by the owner']), $block('stage', 'stage', 12, 0), $block('ownlink', 'link', 4, 0, ['title' => 'Rules', 'url' => 'https://example.com/rules', 'icon' => 'map']), $block('servers', 'servers', 12, 0)],
        'server' => [$block('console', 'console', 12, 0), $block('disk', 'disk', 4, 0), $block('processor', 'cpu', 4, 0), $block('address', 'address', 4, 0), $block('scene', 'picture', 12, 8, ['scene' => 'fjord'])],
    ],
    'order' => ['server' => ['settings', 'files', 'backups']], 'hidden' => ['server:startup'], 'icons' => ['server:files' => 'map'],
    'links' => [['label' => 'Our rules', 'url' => 'https://example.com/rules', 'icon' => 'map', 'place' => 'menu']],
    'rules' => [['target' => "[data-ui='button']", 'name' => 'Buttons', 'where' => 'all', 'state' => 'normal', 'scheme' => 'both', 'page' => null, 'off' => false, 'set' => ['borderColor' => 'primary']]],
    'worlds' => [['match' => 'Creative', 'scene' => 'city']],
    'folders' => [['id' => 'survival', 'name' => 'Survival games', 'icon' => 'map', 'match' => 'Survival']],
]));
[$people, $guest] = Roost\Content::split($content);
Pterodactyl\Facades\Extensions::settings('roost')->setMany(['content' => $people, 'guest' => $guest]);
app(Roost\Versions::class)->add(['name' => 'Before the update', 'settings' => $plain, 'content' => Roost\Content::EMPTY], 'admin');
echo json_encode(['content' => $content, 'values' => $values, 'pictures' => $pictures]).PHP_EOL;
