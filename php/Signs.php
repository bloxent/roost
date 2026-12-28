<?php

declare(strict_types=1);

namespace Roost;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Facades\Extensions;
use Pterodactyl\Models\Backup;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;

/**
 * Which servers of a list need somebody, and how many people are on them: one answer for all of them. It asks no node. Crashes and people come from the
 * extension Insights, people also from Players, the end of what was paid from Shop. What is not there, or older, says nothing.
 */
final class Signs
{
    private const int DAY = 86_400;

    /** Seconds before the end of what was paid. */
    private const int SOON = 3 * self::DAY;

    /** Seconds this answer may spend on the questions to Insights. What is left is asked with the next one. */
    private const float TIME = 0.25;

    /** @param list<string> $uuids @return array<string, array<string, int>> by uuid; servers nobody has to look at are missing */
    public static function of(User $user, array $uuids): array
    {
        $servers = Server::query()->whereIn('uuid', $uuids)->with('subusers')->get()->filter(fn (Server $server): bool => self::opens($user, $server))->keyBy('uuid');
        $signs = [];
        $say = static function (string $uuid, string $what, ?int $value) use (&$signs): void {
            if ($value !== null) {
                $signs[$uuid][$what] = $value;
            }
        };
        foreach (self::failed($servers->filter(fn (Server $one): bool => $user->can('backup.read', $one))) as $uuid => $at) {
            $say($uuid, 'backup', $at);
        }
        if (self::there('insights', \Insights\Insights::class) && \Insights\Insights::API === 1) {
            foreach (self::insights($servers->filter(fn (Server $one): bool => $user->can('ext.insights.view', $one))) as $uuid => [$crash, $people]) {
                $say($uuid, 'crash', $crash);
                $say($uuid, 'people', $people);
            }
        }
        if (self::there('players', \Players\Online::class) && method_exists(\Players\Online::class, 'known')) {
            foreach ($servers as $uuid => $server) {
                // What Players found a moment ago for somebody who looked at the list there.
                $known = rescue(fn (): ?array => $user->can('ext.players.view', $server) ? \Players\Online::known($server) : null, report: false);
                $say($uuid, 'people', is_int($known['count'] ?? null) && ($known['source'] ?? null) !== 'off' ? $known['count'] : null);
            }
        }
        if (self::there('shop', \Shop\Shop::class) && \Shop\Shop::VERSION >= 1) {
            foreach (self::ending($user) as $uuid => $at) {
                if (isset($servers[$uuid])) {
                    $say($uuid, 'ends', $at);
                }
            }
        }

        return $signs;
    }

    public static function opens(User $user, Server $server): bool
    {
        return $user->root_admin || $server->owner_id === $user->id || $server->subusers->contains('user_id', $user->id);
    }

    private static function there(string $id, string $class): bool
    {
        return Extensions::isAvailable($id) && class_exists($class);
    }

    /** The last backup did not work. @param Collection<string, Server> $servers @return array<string, int> */
    private static function failed(Collection $servers): array
    {
        $uuids = $servers->pluck('uuid', 'id');
        if ($uuids->isEmpty()) {
            return [];
        }
        $last = Backup::query()->whereIn('server_id', $uuids->keys())->whereNotNull('completed_at')->groupBy('server_id')->selectRaw('max(id) as last')->pluck('last');

        return Backup::query()->whereIn('id', $last)->where('is_successful', false)->where('completed_at', '>', now()->subDays(30))->get(['server_id', 'completed_at'])
            ->mapWithKeys(fn (Backup $one): array => [$uuids[$one->server_id] => $one->completed_at->getTimestamp()])->all();
    }

    /** When it crashed, if that is the last thing that happened to it, and how many people are on it. @param Collection<string, Server> $servers @return array<string, array{int|null, int|null}> */
    private static function insights(Collection $servers): array
    {
        $key = static fn (string $uuid): string => "roost:signs:$uuid";
        $known = $servers->isEmpty() ? [] : Cache::many($servers->keys()->map($key)->all());
        $found = [];
        $until = microtime(true) + self::TIME;
        foreach ($servers as $uuid => $server) {
            $one = $known[$key($uuid)] ?? null;
            if ($one === null) {
                if (microtime(true) > $until) {
                    continue;
                }
                $one = rescue(fn (): array => [self::crashed($server), \Insights\Insights::now($server)['players'] ?? null], [null, null], false);
                Cache::put($key($uuid), $one, 55);
            }
            $found[$uuid] = $one;
        }

        return $found;
    }

    private static function crashed(Server $server): ?int
    {
        $marks = array_filter(\Insights\Insights::marks($server, now()->subDays(7), now()), fn (array $one): bool => in_array($one['kind'], ['start', 'stop', 'restart', 'crash', 'node'], true));
        $last = end($marks);

        return $last !== false && $last['kind'] === 'crash' ? $last['at'] : null;
    }

    /** What this person paid for and what ends soon without going on by itself. @return array<string, int> */
    private static function ending(User $user): array
    {
        return Cache::remember("roost:ends:$user->id", 120, fn (): array => rescue(function () use ($user): array {
            $ends = [];
            foreach (\Shop\Shop::orders($user) as $one) {
                $at = $one['ends_at'] ?? null;
                if (is_int($at) && $at < time() + self::SOON && ! ($one['auto'] ?? false) && is_string($one['server']['uuid'] ?? null) && in_array($one['status'] ?? null, ['active', 'ending'], true)) {
                    $ends[$one['server']['uuid']] = $at;
                }
            }

            return $ends;
        }, [], false));
    }
}
