<?php
// More places, machines, people and servers, as rows only: no machine answers for them.
require '/app/vendor/autoload.php'; (require '/app/bootstrap/app.php')->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Str; use Pterodactyl\Models\{Allocation, Location, Node, Server, User};
$first = Node::query()->where('name', 'Real')->first();
$far = Location::query()->find(Node::query()->where('name', 'Dead')->value('location_id')) ?? Location::query()->firstWhere('short', 'far') ?? Location::query()->forceCreate(['short' => 'far', 'long' => 'Far away']);
$dead = Node::query()->where('name', 'Dead')->first() ?? tap($first->replicate(), fn ($n) => $n->forceFill(['uuid' => (string) Str::uuid(), 'name' => 'Dead', 'location_id' => $far->id, 'fqdn' => '10.242.52.77', 'daemon_token_id' => Str::random(16)])->save());
$word = User::query()->where('username', 'admin')->value('password');
foreach (['friend', 'person', 'helper', 'stranger', 'many'] as $n) User::query()->where('username', $n)->exists() || User::query()->forceCreate(['uuid' => (string) Str::uuid(), 'username' => $n, 'email' => "$n@example.test", 'name_first' => 'T', 'name_last' => $n, 'password' => $word, 'language' => 'en', 'root_admin' => false]);
$model = Server::query()->where('name', 'Survival')->first();
$make = function (string $name, string $user, Node $node) use ($model) {
    if (Server::query()->where('name', $name)->exists()) return;
    $a = Allocation::query()->forceCreate(['node_id' => $node->id, 'ip' => '10.242.52.1', 'ip_alias' => crc32($name) % 2 ? 'play.example.test' : null, 'port' => 40000 + Allocation::query()->max('id')]);
    $s = $model->replicate(['identifier', 'uuid', 'uuidShort']); $u = (string) Str::uuid();
    $s->forceFill(['uuid' => $u, 'uuidShort' => substr($u, 0, 8), 'name' => $name, 'owner_id' => User::query()->where('username', $user)->value('id'), 'node_id' => $node->id, 'allocation_id' => $a->id, 'external_id' => null, 'status' => null, 'installed_at' => now()])->save();
    $a->forceFill(['server_id' => $s->id])->save();
};
foreach (['Skyblock', 'Valheim night', 'Rust island', 'Test bench', 'Proxy', 'مدينة الزرازير'] as $n => $name) $make($name, 'admin', $n % 3 ? $first : $dead);
for ($i = 1; $i <= 120; $i++) $make(sprintf('Many %03d', $i), 'many', $first);
$helper = User::query()->where('username', 'helper')->first();
foreach (['Survival' => ['websocket.connect', 'control.console'], 'Skyblock' => ['websocket.connect', 'backup.read']] as $name => $can) { $s = Server::query()->where('name', $name)->first(); Pterodactyl\Models\Subuser::query()->where(['server_id' => $s->id, 'user_id' => $helper->id])->exists() || Pterodactyl\Models\Subuser::query()->forceCreate(['server_id' => $s->id, 'user_id' => $helper->id, 'permissions' => $can]); }
// The page of the worlds shows where Java starts something; the pretended game does not mind the words.
Server::query()->whereIn('name', ['Survival', 'Creative'])->update(['startup' => 'python /game.py java -jar server.jar']);
echo Server::query()->count(), ' servers', PHP_EOL;
