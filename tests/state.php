<?php

// php state.php keep|back <file>: writes down everything the panel holds for Roost, or puts it back, so tests may change what they like.
require '/app/vendor/autoload.php';
(require '/app/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;

[, $what, $file] = $argv;
$rows = fn () => DB::table('extension_settings')->where('extension', 'roost');
if ($what === 'keep') {
    file_put_contents($file, json_encode($rows()->get(), JSON_THROW_ON_ERROR));
    echo $rows()->count(), ' kept', PHP_EOL;
    exit;
}
$kept = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
DB::transaction(function () use ($rows, $kept): void {
    $rows()->delete();
    foreach (array_chunk($kept, 200) as $some) {
        DB::table('extension_settings')->insert($some);
    }
});
Illuminate\Support\Facades\Cache::flush();
echo count($kept), ' back', PHP_EOL;
