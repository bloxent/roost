<?php

declare(strict_types=1);

namespace Roost;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Pterodactyl\Facades\Activity;
use Pterodactyl\Services\Extensions\ExtensionRepository;
use Pterodactyl\Services\Extensions\ExtensionSettingValueGuard;

/**
 * The shop beside this panel (Paymenter with Roost). It wears the design of the panel: it asks for it, is told when it changed, and may choose
 * another one of the ready-made ones for both. Nothing about people, servers or payments goes this way, only how things look.
 */
final class Shop
{
    /** What a ready-made design never takes from the owner; the same as in src/designer/DesignPicker.tsx. */
    private const array KEPT = ['logoHeight', 'signinTitle', 'signinText', 'signinHello', 'signinButton', 'footer', 'windows', 'shortcuts', 'shopTitle', 'shopText'];

    public function __construct(private readonly ExtensionRepository $extensions, private readonly Look $look) {}

    /** @return array{shop: ?string, at: ?int, code: ?string} what the owner sees in Loupe */
    public function about(): array
    {
        $kept = $this->kept();

        return ['shop' => $kept['shop'] ?? null, 'at' => $kept['at'] ?? null, 'code' => isset($kept['secret']) ? $this->code($this->secret()) : null];
    }

    /** A new secret. The shop joined before is no longer listened to. */
    public function renew(): array
    {
        $this->keep(['secret' => Crypt::encryptString(bin2hex(random_bytes(32)))]);
        Activity::event('admin:theme.shop-code')->property(['theme' => 'roost'])->log();

        return $this->about();
    }

    public function leave(): array
    {
        $this->keep([]);
        Activity::event('admin:theme.shop-leave')->property(['theme' => 'roost'])->log();

        return $this->about();
    }

    public function ask(Request $request): JsonResponse
    {
        $this->remember($request);

        return response()->json($this->design());
    }

    public function choose(Request $request): JsonResponse
    {
        $this->remember($request);
        $data = $request->validate(['design' => ['required', 'string', 'regex:/^[a-z0-9-]{1,40}$/D'], 'settings' => ['required', 'array', 'max:400'], 'boards' => ['present', 'array']]);
        $declared = Look::declared();
        // Everything the design does not name goes back to the start, as in Loupe. Pictures and words of the owner stay.
        $values = array_map(fn (array $one): mixed => $one['default'] ?? null, array_filter($declared, fn (array $one, string $key): bool => $one['type'] !== 'image' && ! in_array($key, self::KEPT, true), ARRAY_FILTER_USE_BOTH));
        $values = array_replace($values, array_intersect_key($data['settings'], $values));
        $definition = $this->look->definition();
        $values = Validator::make($values, array_intersect_key($definition->validationRules(), $values))->validate();
        abort_if($values === [], 422);
        ExtensionSettingValueGuard::assertValues($values);
        $settings = $this->extensions->settings('roost');
        $content = Content::check(['boards' => $data['boards']] + array_replace(Content::EMPTY, (array) $settings->get('content', []), (array) $settings->get('guest', [])));
        [$people, $guest] = Content::split($content);
        $definition->update($values);
        $settings->setMany(['content' => $people, 'guest' => $guest]);
        Activity::event('admin:theme.settings')->property(['theme' => 'roost', 'design' => $data['design'], 'from' => 'shop'])->log();

        return response()->json($this->design());
    }

    /** Single values from Loupe in the shop, checked like those from Loupe in the panel. */
    public function change(Request $request): JsonResponse
    {
        $this->remember($request);
        $given = $request->validate(['settings' => ['required', 'array', 'max:400']])['settings'];
        abort_if(array_filter(array_keys($given), fn (string|int $key): bool => (Look::declared()[$key]['type'] ?? 'image') === 'image') !== [], 422);
        $definition = $this->look->definition();
        $values = Validator::make($given, array_intersect_key($definition->validationRules(), $given))->validate();
        abort_if($values === [], 422);
        ExtensionSettingValueGuard::assertValues($values);
        $definition->update($values);
        Activity::event('admin:theme.settings')->property(['theme' => 'roost', 'settings' => array_keys($values), 'from' => 'shop'])->log();

        return response()->json($this->design());
    }

    /** Tells the shop after the answer went out, so that nobody waits for it. A shop that does not answer asks again by itself. */
    public function changed(): void
    {
        if (! isset($this->kept()['shop'])) {
            return;
        }
        app()->terminating(function (): void {
            rescue(function (): void {
                [$path, $body] = ['/roost/changed', '{}'];
                [$time, $once] = [(string) time(), bin2hex(random_bytes(16))];
                Http::connectTimeout(4)->timeout(12)->withoutRedirecting()->withBody($body, 'application/json')
                    ->withHeaders(['X-Roost-Time' => $time, 'X-Roost-Once' => $once, 'X-Roost-Sign' => $this->sign('POST', $path, $time, $once, $body)])
                    ->post($this->kept()['shop'].$path);
            }, report: false);
        });
    }

    /** @return array<string, mixed> */
    private function design(): array
    {
        $values = $this->look->values();

        return ['roost' => 1, 'version' => substr(hash('sha256', (string) json_encode($values)), 0, 16), 'settings' => $values];
    }

    /** Lets only our shop through and keeps where it is. */
    private function remember(Request $request): void
    {
        abort_unless($this->signed($request), 403);
        $shop = rtrim((string) $request->input('shop'), '/');
        abort_unless(strlen($shop) <= 300 && preg_match('~^https?://[^\s/?#@]+(?:/[^\s?#@]*)?$~iD', $shop) === 1, 422);
        $kept = $this->kept();
        if (($kept['shop'] ?? null) !== $shop || ($kept['at'] ?? 0) < time() - 300) {
            $this->keep(['shop' => $shop, 'at' => time()] + $kept);
        }
    }

    private function signed(Request $request): bool
    {
        [$time, $once, $sign] = array_map(fn (string $name): string => (string) $request->header("X-Roost-$name"), ['Time', 'Once', 'Sign']);
        if (! isset($this->kept()['secret']) || strlen($request->getContent()) > 200_000 || ! ctype_digit($time) || abs(time() - (int) $time) > 300 || preg_match('/^[0-9a-f]{32}$/D', $once) !== 1) {
            return false;
        }

        return hash_equals($this->sign($request->method(), '/'.ltrim($request->path(), '/'), $time, $once, $request->getContent()), $sign) && Cache::add("roost-once:$once", true, 900);
    }

    private function sign(string $method, string $path, string $time, string $once, string $body): string
    {
        return hash_hmac('sha256', implode("\n", [$method, $path, $time, $once, hash('sha256', $body)]), $this->secret());
    }

    private function secret(): string
    {
        return Crypt::decryptString($this->kept()['secret']);
    }

    /** Where this panel is and the secret, in one line to copy. */
    private function code(string $secret): string
    {
        return 'roost1.'.rtrim(strtr(base64_encode((string) json_encode(['u' => rtrim((string) config('app.url'), '/'), 's' => $secret], JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
    }

    /** @return array<string, mixed> */
    private function kept(): array
    {
        return (array) $this->extensions->settings('roost')->get('shop', []);
    }

    /** @param array<string, mixed> $value */
    private function keep(array $value): void
    {
        $this->extensions->settings('roost')->set('shop', $value);
    }
}
