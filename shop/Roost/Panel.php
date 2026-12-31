<?php

namespace Paymenter\Extensions\Others\Roost;

use App\Models\Extension;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** The way to the panel. It holds the design of both sides; the shop asks for it, and may tell it that the owner chose another one here. */
final class Panel
{
    /** @var array{u: string, s: string}|null */
    private ?array $code = null;

    public function __construct()
    {
        $given = rescue(fn () => Extension::where('extension', 'Roost')->first()?->settings->firstWhere('key', 'panel')?->value, null, report: false);
        if (is_string($given) && str_starts_with($given = trim($given), 'roost1.')) {
            $code = json_decode((string) base64_decode(strtr(substr($given, 7), '-_', '+/'), true), true);
            if (is_array($code) && is_string($code['u'] ?? null) && is_string($code['s'] ?? null) && strlen($code['s']) >= 40 && preg_match('~^https?://[^\s/?#@]+(?:/[^\s?#@]*)?$~iD', $code['u'])) {
                $this->code = ['u' => rtrim($code['u'], '/'), 's' => $code['s']];
            }
        }
    }

    public function known(): bool
    {
        return $this->code !== null;
    }

    /** Gets the design of the panel and keeps it. When the panel does not answer, the shop goes on with the one it has. */
    public function fetch(): bool
    {
        return $this->known() && rescue(function (): bool {
            // The panel learns our address with the first signed question, so that it can say when something changes.
            $answer = $this->send('POST', '/extensions/roost/shop', ['shop' => self::home()]);

            return $answer !== null && $this->take($answer);
        }, false);
    }

    /**
     * Where this shop is. When Paymenter could not read its settings, for a moment without a database, it goes on with "http://localhost" and says
     * nothing. The panel would believe it and tell nobody about a new design any more, so then nothing is asked at all.
     */
    private static function home(): string
    {
        return filled(config('settings')) ? rtrim(url('/'), '/') : throw new \RuntimeException('The settings of the shop are not there.');
    }

    /** @param array<string, mixed> $design one of designs.json */
    public function choose(array $design): bool
    {
        return $this->known() && rescue(function () use ($design): bool {
            $answer = $this->send('POST', '/extensions/roost/choose', ['design' => $design['id'], 'settings' => $design['settings'], 'boards' => $design['boards'], 'shop' => self::home()]);

            return $answer !== null && $this->take($answer);
        }, false);
    }

    /** @param array<string, mixed> $settings single values, everything else stays */
    public function change(array $settings): bool
    {
        return $this->known() && rescue(function () use ($settings): bool {
            $answer = $this->send('POST', '/extensions/roost/change', ['settings' => $settings, 'shop' => self::home()]);

            return $answer !== null && $this->take($answer);
        }, false);
    }

    /** Whether a message comes from our panel: signed with the secret of both, not older than five minutes, never seen before. */
    public function signed(Request $request): bool
    {
        [$time, $once, $sign] = array_map(fn (string $name): string => (string) $request->header("X-Roost-$name"), ['Time', 'Once', 'Sign']);
        if (! $this->known() || ! ctype_digit($time) || abs(time() - (int) $time) > 300 || ! preg_match('/^[0-9a-f]{32}$/D', $once)) {
            return false;
        }

        return hash_equals($this->sign($request->method(), '/'.ltrim($request->path(), '/'), $time, $once, $request->getContent()), $sign) && Cache::add("roost-once:$once", true, 900);
    }

    private function sign(string $method, string $path, string $time, string $once, string $body): string
    {
        return hash_hmac('sha256', implode("\n", [$method, $path, $time, $once, hash('sha256', $body)]), $this->code['s']);
    }

    /** @return array<string, mixed>|null */
    private function send(string $method, string $path, array $data): ?array
    {
        $body = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        [$time, $once] = [(string) time(), bin2hex(random_bytes(16))];
        $answer = Http::connectTimeout(4)->timeout(10)->withoutRedirecting()->acceptJson()->withBody($body, 'application/json')
            ->withHeaders(['X-Roost-Time' => $time, 'X-Roost-Once' => $once, 'X-Roost-Sign' => $this->sign($method, $path, $time, $once, $body)])
            ->send($method, $this->code['u'].$path);

        return $answer->successful() && strlen($answer->body()) < 900_000 ? $answer->json() : null;
    }

    /** @param array<string, mixed> $answer */
    private function take(array $answer): bool
    {
        if (($answer['roost'] ?? null) !== 1 || ! is_array($answer['settings'] ?? null)) {
            return false;
        }
        // Pictures are files of the panel: "/storage/..." means there, not here.
        $settings = array_filter(array_intersect_key($answer['settings'], Design::declared()), fn ($one): bool => $one === null || is_scalar($one));
        foreach ($settings as $key => $value) {
            if (Design::declared()[$key]['type'] === 'image' && is_string($value) && str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
                $settings[$key] = $this->code['u'].$value;
            }
        }
        // Only what differs from the start is worth keeping.
        $settings = array_filter($settings, fn ($value, $key): bool => $value !== null && $value !== (Design::declared()[$key]['default'] ?? null), ARRAY_FILTER_USE_BOTH);
        $name = $answer['design'] ?? null;
        Design::keep(['from' => 'panel', 'panel' => $this->code['u'], 'design' => is_string($name) ? substr($name, 0, 40) : null, 'version' => (string) ($answer['version'] ?? ''), 'settings' => $settings]);

        return true;
    }
}
