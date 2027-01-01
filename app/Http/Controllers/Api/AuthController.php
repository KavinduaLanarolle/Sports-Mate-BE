<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\EmailCodeService;
use App\Support\Present;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly EmailCodeService $otp) {}

    public function sendCode(Request $request)
    {
        $request->validate(['email' => 'required|string|max:120']);
        $code = $this->otp->send($request->string('email'));

        return array_filter([
            'message' => 'Code sent.',
            'debug_code' => config('sportsmate.otp_debug') ? $code : null,
        ]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|string|max:120',
            'code' => 'required|digits:6',
            'name' => 'nullable|string|max:80',
            'device' => 'nullable|string|max:60',
        ]);
        $user = $this->otp->verify($data['email'], $data['code'], $data['name'] ?? null);

        return [
            'token' => $user->createToken($data['device'] ?? 'app')->plainTextToken,
            'user' => Present::user($user),
        ];
    }

    public function me(Request $request)
    {
        return ['data' => Present::user($request->user())];
    }

    public function update(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:80']);
        $request->user()->update($data);

        return ['data' => Present::user($request->user())];
    }

    public function wallet(Request $request)
    {
        return [
            'balance' => $request->user()->wallet_balance,
            'data' => $request->user()->walletTransactions()->latest()->limit(50)->get(['amount', 'description', 'created_at']),
        ];
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->noContent();
    }
}
