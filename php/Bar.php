<?php

declare(strict_types=1);

namespace Roost;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;

/** The servers of the bar with their state. Each node is asked once for all its servers, and its answer serves everybody for a while. */
final class Bar
{
    /** Seconds an answer of a node counts, and how long one that is silent is left alone. */
    private const int FRESH = 25;

    private const int SILENT = 60;

    /** @param list<string> $uuids @return list<array{uuid: string, id: string, name: string, state: string|null}> in the order they were asked for */
    public static function of(User $user, array $uuids): array
    {
        $servers = Server::query()->whereIn('uuid', $uuids)->with(['subusers', 'node'])->get()->filter(fn (Server $server): bool => Signs::opens($user, $server))->keyBy('uuid');
        $states = self::states($servers->pluck('node')->filter()->unique('id')->keyBy('id'));
        $new = (bool) config('pterodactyl.features.new_server_identifiers');
        $all = [];
        foreach ($uuids as $uuid) {
            if ($server = $servers->get($uuid)) {
                $state = $server->status !== null ? (string) $server->status : ($states[$server->node_id][$uuid] ?? null);
                $all[] = ['uuid' => $uuid, 'id' => $new ? $server->identifier : $server->uuidShort, 'name' => $server->name, 'state' => $state];
            }
        }

        return $all;
    }

    /** @param Collection<int, Node> $nodes @return array<int, array<string, string>> */
    private static function states(Collection $nodes): array
    {
        $states = [];
        $ask = [];
        foreach ($nodes as $id => $node) {
            $known = Cache::get("roost:node:$id");
            if ($known !== null) {
                $states[$id] = $known;
            } elseif (! $node->isUnderMaintenance() && Cache::add("roost:asking:$id", 1, 10)) {
                // Whoever comes while somebody asks already does not wait: the next look a moment later has it.
                $ask[$id] = $node;
            }
        }
        if ($ask === []) {
            return $states;
        }
        $answers = rescue(fn (): array => Http::pool(fn ($pool): array => array_map(
            fn (Node $node): mixed => $pool->as((string) $node->id)->withToken($node->getDecryptedKey())->acceptJson()->connectTimeout(2)->timeout(4)
                ->withOptions(['verify' => App::isProduction()])->get($node->getConnectionAddress().'/api/servers'),
            array_values($ask),
        )), [], false);
        foreach (array_keys($ask) as $id) {
            $answer = $answers[$id] ?? null;
            $list = $answer instanceof Response && $answer->successful() ? json_decode($answer->body(), true, 32) : null;
            $found = [];
            foreach (is_array($list) ? $list : [] as $one) {
                if (is_string($one['configuration']['uuid'] ?? null) && is_string($one['state'] ?? null)) {
                    $found[$one['configuration']['uuid']] = $one['state'];
                }
            }
            Cache::put("roost:node:$id", $found, is_array($list) ? self::FRESH : self::SILENT);
            Cache::forget("roost:asking:$id");
            $states[$id] = $found;
        }

        return $states;
    }
}
