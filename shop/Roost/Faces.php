<?php

namespace Paymenter\Extensions\Others\Roost;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** The picture of a person: their own, else the one of Gravatar or their letters, as the owner wants. */
final class Faces
{
    public const int SIZE = 256;

    private const int MOST = 400_000;

    private const array TONES = ['#2f6f6a', '#3c5f95', '#7a4a86', '#8a4a3a', '#566b2c', '#875c12', '#a03f5d', '#4f569a'];

    /** Whether the owner asks Gravatar. Off, no address of a customer leaves the shop, not even as a hash. */
    public static bool $gravatar = true;

    /** @var array<int, ?string> */
    private static array $known = [];

    public static function of(?User $user): string
    {
        return ($user ? self::own($user) : null) ?? ($user && self::$gravatar ? $user->avatar : self::letters($user?->name ?? '', (int) $user?->id));
    }

    public static function own(User $user): ?string
    {
        // A shop that was updated by hand has no table before its migrations ran.
        $file = array_key_exists($user->id, self::$known) ? self::$known[$user->id] : self::$known[$user->id] = rescue(fn (): ?string => DB::table('ext_roost_faces')->where('user_id', $user->id)->value('file'), report: false);

        return $file === null ? null : Storage::disk('public')->url($file);
    }

    /** Takes a square PNG that the browser has made small. Anything else is refused. */
    public static function put(User $user, string $data): bool
    {
        if (! preg_match('~^data:image/png;base64,([A-Za-z0-9+/]+={0,2})$~D', $data, $found) || strlen($found[1]) > self::MOST || ($png = base64_decode($found[1], true)) === false) {
            return false;
        }
        $is = @getimagesizefromstring($png);
        if (! $is || $is[2] !== IMAGETYPE_PNG || $is[0] !== self::SIZE || $is[1] !== self::SIZE || ! ($png = self::drawn($png))) {
            return false;
        }
        $file = 'roost/people/'.Str::random(40).'.png';
        if (! Storage::disk('public')->put($file, $png)) {
            return false;
        }
        self::drop($user);
        DB::table('ext_roost_faces')->insert(['user_id' => $user->id, 'file' => $file, 'created_at' => now()]);
        self::$known[$user->id] = $file;

        return true;
    }

    public static function drop(User $user): void
    {
        $file = rescue(fn (): ?string => DB::table('ext_roost_faces')->where('user_id', $user->id)->value('file'), report: false);
        self::$known[$user->id] = null;
        if ($file !== null) {
            DB::table('ext_roost_faces')->where('user_id', $user->id)->delete();
            Storage::disk('public')->delete($file);
        }
    }

    public static function forgetKnown(): void
    {
        self::$known = [];
    }

    /** Drawn anew, so that nothing but the picture is kept: no place, no camera, no text hidden in the file. */
    private static function drawn(string $png): ?string
    {
        $from = @imagecreatefromstring($png);
        if (! $from) {
            return null;
        }
        imagesavealpha($from, true);
        ob_start();
        $good = imagepng($from, null, 9);
        $made = (string) ob_get_clean();

        return $good && $made !== '' ? $made : null;
    }

    /** One or two letters on a quiet colour that stays the same for a person. */
    private static function letters(string $name, int $id): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $say = implode('', array_map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)), count($words) > 2 ? [$words[0], end($words)] : $words)) ?: '?';
        // Arabic letters would grow together to something nobody reads: one is enough.
        $say = preg_match('/\p{Arabic}/u', $say) ? mb_substr($say, 0, 1) : $say;
        $tone = self::TONES[$id % count(self::TONES)];

        return 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><path fill="'.$tone.'" d="M0 0h64v64H0z"/><text x="32" y="33" fill="#fff" font-family="system-ui,sans-serif" font-weight="700" font-size="'.(mb_strlen($say) > 1 ? 26 : 32).'" text-anchor="middle" dominant-baseline="central">'.e($say).'</text></svg>');
    }
}
