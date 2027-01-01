<?php

namespace App\Services;

use App\Mail\SignInCode;
use App\Models\EmailCode;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Password-free sign-in: we email a 6-digit code, the player types it back. */
class EmailCodeService
{
    public static function normalise(string $email): string
    {
        $email = mb_strtolower(trim($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) {
            throw ValidationException::withMessages(['email' => 'Enter your email address, like nimal@gmail.com.']);
        }

        return $email;
    }

    /** Emails a 6-digit code. Returns the code (only shown to the client when otp_debug is on). */
    public function send(string $email): string
    {
        $email = self::normalise($email);
        $code = (string) random_int(100000, 999999);

        EmailCode::where('email', $email)->delete();
        EmailCode::create(['email' => $email, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(10)]);

        try {
            Mail::to($email)->send(new SignInCode($code));
        } catch (\Throwable $e) {
            Log::error('Sign-in email failed: '.$e->getMessage());
            if (! config('sportsmate.otp_debug')) {
                throw ValidationException::withMessages(['email' => "We couldn't send the email just now. Try again in a minute."]);
            }
        }

        return $code;
    }

    public function verify(string $email, string $code, ?string $name = null): User
    {
        $email = self::normalise($email);
        $row = EmailCode::where('email', $email)->latest('id')->first();

        if (! $row || $row->expires_at->isPast() || $row->attempts >= 5) {
            throw ValidationException::withMessages(['code' => 'That code has expired. Send a new one.']);
        }
        if (! Hash::check($code, $row->code_hash)) {
            $row->increment('attempts');
            throw ValidationException::withMessages(['code' => 'That code is not right. Check the email and try again.']);
        }
        $row->delete();

        $user = User::firstOrCreate(['email' => $email]);
        $user->forceFill(['email_verified_at' => now()]);
        if ($name && ! $user->name) {
            $user->name = $name;
        }
        $user->save();

        return $user;
    }
}
