<?php

// Pictures of people and the shop as an app. In the container of a local test shop: php tests/shop-faces.php. Everything is undone.
require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Paymenter\Extensions\Others\Roost\App;
use Paymenter\Extensions\Others\Roost\Faces;

$right = $wrong = 0;
$is = function (string $what, mixed $want, mixed $got) use (&$right, &$wrong): void { $want === $got ? $right++ : ($wrong++ . print("WRONG $what: ".json_encode($got)."\n")); };
$png = function (int $w = 256, int $h = 256, string $kind = 'png'): string { $i = imagecreatetruecolor($w, $h); imagefill($i, 0, 0, imagecolorallocate($i, 30, 90, 160)); ob_start(); $kind === 'gif' ? imagegif($i) : imagepng($i); return (string) ob_get_clean(); };
$as = fn (string $bytes): string => 'data:image/png;base64,'.base64_encode($bytes);
$ask = function (string $path) use ($app) { return $app->make(Illuminate\Contracts\Http\Kernel::class)->handle(Request::create($path)); };
DB::beginTransaction();
Storage::fake('public');
$made = fn (string $mail): User => User::withoutEvents(fn () => User::create(['first_name' => 'Mira', 'last_name' => 'Vogel', 'email' => $mail, 'password' => 'x'.bin2hex(random_bytes(9))]));
$a = $made('face-a@example.test'); $b = $made('face-b@example.test');
Faces::$gravatar = true;
$is('gravatar without one', true, str_contains(Faces::of($a), 'gravatar.com'));
Faces::$gravatar = false;
$svg = base64_decode(substr(Faces::of($a), 26));
$is('letters', true, str_contains($svg, '>MV</text>'));
$a->first_name = '<b>"'; $a->last_name = '&'; $bad = base64_decode(substr(Faces::of($a), 26));
$is('a name is no code', false, str_contains($bad, '<b>')); $is('still a picture', true, simplexml_load_string($bad) !== false);
$a->first_name = 'يارا'; $a->last_name = 'صالح'; $is('arabic: one letter', true, str_contains(base64_decode(substr(Faces::of($a), 26)), '>ي</text>'));
$is('nobody', true, str_contains(base64_decode(substr(Faces::of(null), 26)), '>?</text>'));
foreach (['empty' => '', 'text' => 'hello', 'svg' => 'data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=', 'php as png' => $as('<?php echo 1;'), 'gif as png' => $as($png(kind: 'gif')), 'too wide' => $as($png(300, 256)), 'too small' => $as($png(16, 16)), 'cut off' => $as(substr($png(), 0, 60)), 'too large' => 'data:image/png;base64,'.str_repeat('A', 400_004)] as $name => $data) {
    $is("refused: $name", false, Faces::put($a, $data));
}
$is('nothing kept of those', [], Storage::disk('public')->allFiles());
$hidden = $png(); $hidden = substr($hidden, 0, -12).pack('N', 11).'tEXt'.($t = "Place\0Vienna").pack('N', crc32('tEXt'.$t)); $hidden = substr_replace($hidden, pack('N', strlen($t)), -(strlen($t) + 12), 4).pack('N', 0).'IEND'.pack('N', crc32('IEND'));
$is('the sample hides a word', true, str_contains($hidden, 'Vienna'));
$is('taken', true, Faces::put($a, $as($hidden)));
$all = Storage::disk('public')->allFiles();
$is('one file', 1, count($all)); $is('its name tells nothing', 1, preg_match('~^roost/people/[A-Za-z0-9]{40}\.png$~', $all[0]));
$is('the hidden word is gone', false, str_contains(Storage::disk('public')->get($all[0]), 'Vienna'));
$is('shown', true, str_ends_with(Faces::of($a), $all[0])); $is('not for others', null, Faces::own($b));
$is('a second one', true, Faces::put($a, $as($png()))); $now = Storage::disk('public')->allFiles(); $is('takes the place of the first', [1, false], [count($now), $now === $all]);
$is('data', [['picture' => Faces::own($a)]], array_values(array_filter(event('bxguard.data', [$a]), fn ($one) => is_array($one) && array_key_exists('picture', $one))));
Faces::drop($a); $is('taken away', [null, []], [Faces::own($a), Storage::disk('public')->allFiles()]);
Faces::put($b, $as($png())); event(new Illuminate\Database\Events\ModelsPruned('x', 0)); $b->delete(); $is('goes with the account', [], Storage::disk('public')->allFiles());
$is('no row left', 0, DB::table('ext_roost_faces')->whereIn('user_id', [$a->id, $b->id])->count());
$is('only signed in', true, in_array($app->make(Illuminate\Contracts\Http\Kernel::class)->handle(Request::create('/roost/face', 'POST', server: ['HTTP_ACCEPT' => 'application/json']))->getStatusCode(), [401, 419], true));
App::$on = true; App::$picture = null; $card = $ask('/roost/app.webmanifest'); $said = json_decode($card->getContent(), true);
$is('the card', [200, 'standalone', config('app.name'), 'any'], [$card->getStatusCode(), $said['display'], $said['name'], $said['icons'][0]['sizes']]);
$is('ways', 3, count($said['shortcuts']));
$was = config('app.name'); config(['app.name' => '<script>alert(1)</script>']); $drawn = $ask('/roost/app.svg'); $is('a name is no code in the sign', false, str_contains($drawn->getContent(), '<script')); config(['app.name' => $was]);
Storage::disk('public')->put('roost-app.png', $png(512, 512)); App::$picture = 'roost-app.png'; $is('own sign', ['image/png', '512x512'], array_slice(App::picture(), 1));
App::$picture = 'gone.png'; $is('a sign that is gone', 'image/svg+xml', App::picture()[1]);
App::$on = false; $is('switched off', [404, 404], [$ask('/roost/app.webmanifest')->getStatusCode(), $ask('/roost/app.svg')->getStatusCode()]);
DB::rollBack();
echo "$right right, $wrong wrong\n";
exit($wrong ? 1 : 0);
