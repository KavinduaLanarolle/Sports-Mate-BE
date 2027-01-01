<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\EmailCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly EmailCodeService $otp) {}

    public function show(Request $request)
    {
        return view('web.signin', [
            'email' => session('otp_email'),
            'next' => $this->safeNext($request->query('next', session('otp_next'))),
            'debug' => session('otp_debug'),
        ]);
    }

    public function sendCode(Request $request)
    {
        $request->validate(['email' => 'required|string|max:120']);
        try {
            $code = $this->otp->send($request->string('email'));
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }

        return redirect()->route('signin')->with([
            'otp_email' => EmailCodeService::normalise($request->string('email')),
            'otp_next' => $this->safeNext($request->input('next')),
            'otp_debug' => config('sportsmate.otp_debug') ? $code : null,
            'status' => 'We emailed you a 6-digit code.',
        ]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate(['email' => 'required|string', 'code' => 'required|digits:6', 'name' => 'nullable|string|max:80', 'next' => 'nullable|string']);
        try {
            $user = $this->otp->verify($data['email'], $data['code'], $data['name'] ?? null);
        } catch (ValidationException $e) {
            return redirect()->route('signin')->withErrors($e->errors())->with(['otp_email' => $data['email'], 'otp_next' => $data['next'] ?? null]);
        }
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect($this->safeNext($data['next'] ?? null) ?? route('games.index'));
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /** Only allow redirects back into this app. */
    private function safeNext(?string $next): ?string
    {
        if (! $next) {
            return null;
        }
        $base = rtrim(url('/'), '/');

        return str_starts_with($next, $base.'/') || $next === $base || str_starts_with($next, '/') && ! str_starts_with($next, '//') ? $next : null;
    }
}
