<?php

declare(strict_types=1);

namespace Roost;

use Pterodactyl\Facades\Extensions;
use Pterodactyl\Models\Location;

/** The country and the region the owner gave each location of the panel. Kept apart from the design: a design goes to other panels, these do not. */
final class Places
{
    /** @return list<array{id: int, flag: string|null, name: string|null}> */
    public static function kept(): array
    {
        return array_values((array) Extensions::settings('roost')->get('places', []));
    }

    /** Every location of the panel with what the owner said about it. @return list<array{id: int, short: string, long: string|null, flag: string|null, name: string|null}> */
    public static function all(): array
    {
        $kept = array_column(self::kept(), null, 'id');

        return Location::query()->orderBy('short')->limit(500)->get(['id', 'short', 'long'])
            ->map(static fn (Location $one): array => ['id' => $one->id, 'short' => $one->short, 'long' => $one->long, 'flag' => $kept[$one->id]['flag'] ?? null, 'name' => $kept[$one->id]['name'] ?? null])->all();
    }

    /** @param list<array{id: int, flag?: string|null, name?: string|null}> $places */
    public static function keep(array $places): void
    {
        $known = Location::query()->whereIn('id', array_column($places, 'id'))->pluck('id')->all();
        $said = [];
        foreach ($places as $one) {
            $name = trim((string) ($one['name'] ?? ''));
            if (in_array($one['id'], $known, true) && (($one['flag'] ?? null) !== null || $name !== '')) {
                $said[] = ['id' => $one['id'], 'flag' => $one['flag'] ?? null, 'name' => $name === '' ? null : $name];
            }
        }
        Extensions::settings('roost')->set('places', $said);
    }
}
