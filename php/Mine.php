<?php

declare(strict_types=1);

namespace Roost;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\User;
use Pterodactyl\Services\Extensions\ExtensionRepository;
use Pterodactyl\Services\Extensions\ExtensionSettings;

/** What each person arranged for themselves: the order of their servers, their menu, their pinned servers, blurred addresses. The panel keeps it with the account. */
final class Mine
{
    /** More places than this are not remembered; the servers after them stand as the panel has them. */
    private const int MOST = 2000;

    /** @var array<int, array<string, mixed>> */
    private array $read = [];

    /** @var array<int, array<string, mixed>> what a page gets, once for all views of it */
    private array $page = [];

    public function __construct(private readonly ExtensionRepository $extensions) {}

    private function kept(User $user): ExtensionSettings
    {
        return $this->extensions->settings('roost')->forUser($user);
    }

    public function get(User $user, string $key): mixed
    {
        return ($this->read[$user->id] ??= $this->kept($user)->all())[$key] ?? null;
    }

    public function set(User $user, string $key, mixed $value): void
    {
        $this->kept($user)->set($key, $value);
        unset($this->read[$user->id], $this->page[$user->id]);
    }

    /** What every page needs before it is painted, so that no page asks for it. @return array<string, mixed> */
    public function page(User $user): array
    {
        return $this->page[$user->id] ??= array_filter([
            'menu' => $this->get($user, 'menu'),
            'pins' => $this->get($user, 'pins'),
            'blur' => $this->get($user, 'blur') === true ? true : null,
            'places' => $this->places($user),
        ]);
    }

    /** Where the machines of this person's servers stand, by the name the list of servers has for them. @return array<string, array{flag: string|null, name: string|null}> */
    private function places(User $user): array
    {
        $places = array_column(Places::kept(), null, 'id');
        if ($places === []) {
            return [];
        }
        $nodes = Node::query()->whereIn('location_id', array_keys($places))
            ->when(! $user->root_admin, fn (Builder $query) => $query->whereIn('id', Server::query()->whereIn('id', $user->accessibleServers()->pluck('id'))->select('node_id')))
            ->get(['name', 'location_id']);
        $found = $twice = [];
        foreach ($nodes as $node) {
            $place = ['flag' => $places[$node->location_id]['flag'], 'name' => $places[$node->location_id]['name']];
            // Two machines of one name at two places: nobody can tell which one is meant.
            if (isset($found[$node->name]) && $found[$node->name] !== $place) {
                $twice[$node->name] = true;
            }
            $found[$node->name] = $place;
        }

        return array_diff_key($found, $twice);
    }

    /** The panel's list of servers in this person's order, on every page of it. Servers without a place, such as new ones, come after them. */
    public function sort(Builder $query, User $user): void
    {
        $order = array_values(array_filter((array) $this->get($user, 'order'), is_int(...)));
        if ($order === []) {
            return;
        }
        $id = $query->getModel()->getQualifiedKeyName();
        $cases = implode(' ', array_map(static fn (int $server, int $place): string => "when $server then $place", $order, array_keys($order)));
        $query->orderByRaw("case $id $cases else ".count($order).' end')->orderBy($id);
    }

    /**
     * These servers get this order. They share the places they have now, so that dragging in a folder or on one page moves nothing else.
     *
     * @param  list<string>  $uuids
     * @param  bool  $first  They go before all others instead.
     */
    public function move(User $user, array $uuids, bool $first = false): void
    {
        Cache::lock("roost:order:$user->id", 10)->block(5, function () use ($user, $uuids, $first): void {
            unset($this->read[$user->id]);
            /** @var array<string, int> $all by uuid, as the panel has them */
            $all = Server::query()->whereIn('id', $user->accessibleServers()->pluck('id'))->orderBy('id')->pluck('id', 'uuid')->all();
            $places = array_flip(array_values(array_filter((array) $this->get($user, 'order'), is_int(...))));
            uasort($all, static fn (int $a, int $b): int => ($places[$a] ?? PHP_INT_MAX) <=> ($places[$b] ?? PHP_INT_MAX) ?: $a <=> $b);
            // Only what this person can open is moved, so the answer never tells whether another server exists.
            $moved = array_values(array_unique(array_filter(array_map(static fn (string $uuid): ?int => $all[$uuid] ?? null, $uuids))));
            $now = array_values($all);
            if ($first) {
                $now = [...$moved, ...array_values(array_diff($now, $moved))];
            } else {
                $next = $moved;
                $now = array_map(static function (int $id) use (&$next, $moved): int {
                    return in_array($id, $moved, true) ? (int) array_shift($next) : $id;
                }, $now);
            }
            $this->set($user, 'order', self::short($now));
        });
    }

    /** Without the end that stands as the panel has it anyway. @param list<int> $order @return list<int> */
    private static function short(array $order): array
    {
        $natural = $order;
        sort($natural);
        $end = count($order);
        while ($end > 0 && $order[$end - 1] === $natural[$end - 1]) {
            $end--;
        }

        return array_slice($order, 0, min($end, self::MOST));
    }

    /** Sorts the panel's list for its own pages. Whoever comes with a key of the API gets what the panel's documentation says, and so does the list of other people's servers. */
    public function listed(Builder $query): void
    {
        $request = request();
        $user = $request->hasSession() ? $request->user() : null;
        if ($user instanceof User && ! str_starts_with((string) $request->query('type'), 'admin')) {
            $this->sort($query, $user);
        }
    }
}
