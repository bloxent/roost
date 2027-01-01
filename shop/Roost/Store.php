<?php

namespace Paymenter\Extensions\Others\Roost;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** What the owner made in Loupe. It is too large for Paymenter's settings, which every page loads whole. Asked for like the panel's own store, so Versions.php is the same file on both sides. */
final class Store
{
    public function settings(string $of): self
    {
        return $this;
    }

    public function get(string $key, mixed $else = null): mixed
    {
        // A shop that was updated by hand has no table before its migrations ran. It then looks as it did.
        $value = rescue(fn (): ?string => DB::table('ext_roost_store')->where('key', $key)->value('value'), report: false);

        return $value === null ? $else : json_decode($value, true);
    }

    /** What every page asks for. */
    public function near(string $key): mixed
    {
        // Another shop on the same Paymenter, for example one of a partner, brings its own pages, words and pictures or none.
        if (is_array($own = config('roost.own'))) {
            return $own[$key] ?? null;
        }

        return Cache::rememberForever("roost-store:$key", fn (): array => ['value' => $this->get($key)])['value'] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->setMany([$key => $value]);
    }

    /** @param array<string, mixed> $values */
    public function setMany(array $values): void
    {
        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                DB::table('ext_roost_store')->updateOrInsert(['key' => $key], ['value' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
            }
        });
        array_map(fn (string $key): bool => Cache::forget("roost-store:$key"), array_keys($values));
    }

    public function forget(string $key): void
    {
        DB::table('ext_roost_store')->where('key', $key)->delete();
        Cache::forget("roost-store:$key");
    }
}
