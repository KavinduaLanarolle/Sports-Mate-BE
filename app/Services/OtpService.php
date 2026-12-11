<?php

namespace App\Services;

use App\Models\PhoneOtp;
use App\Models\User;
use App\Services\Sms\SmsSender;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function __construct(private readonly SmsSender $sms) {}

    /** Normalise Sri Lankan numbers to +94XXXXXXXXX. */
    public static function normalise(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with($digits, '94')) {
            $digits = substr($digits, 2);
        }
        $digits = ltrim($digits, '0');
        if (strlen($digits) !== 9) {
            throw ValidationException::withMessages(['phone' => 'Enter a Sri Lankan mobile number, like 077 123 4567.']);
        }

        return '+94'.$digits;
    }

    /** Sends a 6-digit code. Returns the code (only exposed to the client when otp_debug is on). */
    public function send(string $phone): string
    {
        $phone = self::normalise($phone);
        $code = (string) random_int(100000, 999999);

        PhoneOtp::where('phone', $phone)->delete();
        PhoneOtp::create(['phone' => $phone, 'code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(5)]);
        $this->sms->send($phone, "Your Sports Mate code is {$code}. It expires in 5 minutes.");

        return $code;
    }

    public function verify(string $phone, string $code, ?string $name = null): User
    {
        $phone = self::normalise($phone);
        $otp = PhoneOtp::where('phone', $phone)->latest('id')->first();

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= 5) {
            throw ValidationException::withMessages(['code' => 'That code has expired. Send a new one.']);
        }
        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');
            throw ValidationException::withMessages(['code' => 'That code is not right. Check the SMS and try again.']);
        }
        $otp->delete();

        $user = User::firstOrCreate(['phone' => $phone]);
        $user->forceFill(['phone_verified_at' => now()]);
        if ($name && ! $user->name) {
            $user->name = $name;
        }
        $user->save();

        return $user;
    }
}
