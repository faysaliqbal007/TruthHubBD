<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Six digits are guessable by someone using many IP addresses, which the per-IP route
 * throttle cannot see. After five wrong guesses the code is destroyed for that account.
 */
class CodeGuesses
{
    private const LIMIT = 5;

    public static function wrong(User $user): void
    {
        RateLimiter::hit(self::key($user), 900);
        if (!RateLimiter::tooManyAttempts(self::key($user), self::LIMIT)) return;

        $user->forceFill(['verification_code' => null, 'verification_code_expires_at' => null])->save();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        self::reset($user);
    }

    public static function reset(User $user): void
    {
        RateLimiter::clear(self::key($user));
    }

    private static function key(User $user): string
    {
        return 'code-guesses:'.$user->id;
    }
}
